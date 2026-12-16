<?php

declare(strict_types=1);

namespace CV\System\Database\Query;

use CV\System\Database\Contracts\ConnectionInterface;
use InvalidArgumentException;

final class QueryBuilder implements \CV\System\Database\Contracts\QueryBuilderInterface
{
    private string $table = '';
    private array $columns = ['*'];
    private array $wheres = [];
    private array $orders = [];
    private ?int $limitValue = null;
    private ?int $offsetValue = null;

    public function __construct(private readonly ConnectionInterface $connection) {}

    public function from(string $table): self
    {
        $this->table = $table;
        return $this;
    }

    public function select(string|array $columns = ['*']): self
    {
        $this->columns = is_array($columns) ? array_values($columns) : [$columns];
        return $this;
    }

    public function addSelect(string|array $columns): self
    {
        $this->columns = array_merge($this->columns, is_array($columns) ? array_values($columns) : [$columns]);
        return $this;
    }

    public function where(string $column, mixed $operator, mixed $value = null, string $boolean = 'and'): self
    {
        if (func_num_args() === 2) { $value = $operator; $operator = '='; }
        $operator = strtoupper(trim((string) $operator));
        $allowed = ['=', '!=', '<>', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'];
        if (!in_array($operator, $allowed, true)) throw new InvalidArgumentException('Unsupported where operator: ' . $operator);
        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => $operator, 'value' => $value, 'boolean' => strtolower($boolean) === 'or' ? 'or' : 'and'];
        return $this;
    }

    public function orWhere(string $column, mixed $operator, mixed $value = null): self
    {
        return func_num_args() === 2
            ? $this->where($column, '=', $operator, 'or')
            : $this->where($column, $operator, $value, 'or');
    }

    public function whereIn(string $column, array $values, string $boolean = 'and', bool $not = false): self
    {
        $this->wheres[] = ['type' => 'in', 'column' => $column, 'values' => array_values($values), 'not' => $not, 'boolean' => strtolower($boolean) === 'or' ? 'or' : 'and'];
        return $this;
    }

    public function whereNull(string $column, string $boolean = 'and', bool $not = false): self
    {
        $this->wheres[] = ['type' => 'null', 'column' => $column, 'not' => $not, 'boolean' => strtolower($boolean) === 'or' ? 'or' : 'and'];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $direction = strtolower($direction);
        if (!in_array($direction, ['asc', 'desc'], true)) throw new InvalidArgumentException('Order direction must be asc or desc.');
        $this->orders[] = [$column, $direction];
        return $this;
    }

    public function latest(string $column = 'created_at'): self { return $this->orderBy($column, 'desc'); }
    public function oldest(string $column = 'created_at'): self { return $this->orderBy($column, 'asc'); }

    public function limit(int $limit): self
    {
        if ($limit < 0) throw new InvalidArgumentException('Limit cannot be negative.');
        $this->limitValue = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        if ($offset < 0) throw new InvalidArgumentException('Offset cannot be negative.');
        $this->offsetValue = $offset;
        return $this;
    }

    public function get(): array
    {
        [$sql, $bindings] = $this->compileSelect();
        return $this->connection->select($sql, $bindings);
    }

    public function first(): ?array { return $this->limit(1)->get()[0] ?? null; }

    public function value(string $column): mixed
    {
        $row = $this->select([$column])->first();
        return $row === null ? null : reset($row);
    }

    public function count(string $column = '*'): int
    {
        $clone = clone $this;
        $clone->columns = ['COUNT(' . ($column === '*' ? '*' : $this->wrap($column)) . ') AS aggregate'];
        $clone->orders = [];
        $clone->limitValue = null;
        $clone->offsetValue = null;
        [$sql, $bindings] = $clone->compileSelect();
        return (int) (($this->connection->select($sql, $bindings)[0]['aggregate'] ?? 0));
    }

    public function exists(): bool { return $this->limit(1)->get() !== []; }

    public function insert(array $values): string|false
    {
        if ($values === []) throw new InvalidArgumentException('Insert values cannot be empty.');
        if (array_is_list($values)) {
            $rows = $values;
            $columns = array_keys($rows[0] ?? []);
            if ($columns === []) throw new InvalidArgumentException('Insert rows must contain columns.');
            $bindings = [];
            $groups = [];
            foreach ($rows as $row) {
                if (array_keys($row) !== $columns) throw new InvalidArgumentException('All inserted rows must have the same columns in the same order.');
                $groups[] = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                array_push($bindings, ...array_values($row));
            }
        } else {
            $columns = array_keys($values);
            $groups = ['(' . implode(', ', array_fill(0, count($columns), '?')) . ')'];
            $bindings = array_values($values);
        }
        $sql = 'INSERT INTO ' . $this->wrapTable() . ' (' . implode(', ', array_map($this->wrap(...), $columns)) . ') VALUES ' . implode(', ', $groups);
        return $this->connection->insert($sql, $bindings);
    }

    public function update(array $values): int
    {
        if ($values === []) throw new InvalidArgumentException('Update values cannot be empty.');
        $sets = [];
        foreach ($values as $column => $_) $sets[] = $this->wrap((string) $column) . ' = ?';
        [$where, $bindings] = $this->compileWheres();
        $sql = 'UPDATE ' . $this->wrapTable() . ' SET ' . implode(', ', $sets) . $where;
        return $this->connection->statement($sql, [...array_values($values), ...$bindings]);
    }

    public function delete(): int
    {
        [$where, $bindings] = $this->compileWheres();
        return $this->connection->statement('DELETE FROM ' . $this->wrapTable() . $where, $bindings);
    }

    public function toSql(): string { return $this->compileSelect()[0]; }
    public function getBindings(): array { return $this->compileSelect()[1]; }

    private function compileSelect(): array
    {
        if ($this->table === '') throw new InvalidArgumentException('A table must be specified before building a query.');
        $columns = implode(', ', array_map(fn ($column) => $column === '*' ? '*' : $this->wrap((string) $column), $this->columns));
        [$where, $bindings] = $this->compileWheres();
        $sql = 'SELECT ' . $columns . ' FROM ' . $this->wrapTable() . $where;
        if ($this->orders !== []) $sql .= ' ORDER BY ' . implode(', ', array_map(fn ($order) => $this->wrap($order[0]) . ' ' . strtoupper($order[1]), $this->orders));
        if ($this->limitValue !== null) $sql .= ' LIMIT ' . $this->limitValue;
        if ($this->offsetValue !== null) $sql .= ' OFFSET ' . $this->offsetValue;
        return [$sql, $bindings];
    }

    private function compileWheres(): array
    {
        if ($this->wheres === []) return ['', []];
        $parts = [];
        $bindings = [];
        foreach ($this->wheres as $index => $where) {
            $prefix = $index === 0 ? '' : strtoupper($where['boolean']) . ' ';
            $column = $this->wrap($where['column']);
            if ($where['type'] === 'basic') {
                $parts[] = $prefix . $column . ' ' . $where['operator'] . ' ?';
                $bindings[] = $where['value'];
            } elseif ($where['type'] === 'null') {
                $parts[] = $prefix . $column . ($where['not'] ? ' IS NOT NULL' : ' IS NULL');
            } elseif ($where['values'] === []) {
                $parts[] = $prefix . ($where['not'] ? '1 = 1' : '1 = 0');
            } else {
                $parts[] = $prefix . $column . ($where['not'] ? ' NOT IN (' : ' IN (') . implode(', ', array_fill(0, count($where['values']), '?')) . ')';
                array_push($bindings, ...$where['values']);
            }
        }
        return [' WHERE ' . implode(' ', $parts), $bindings];
    }

    private function wrapTable(): string { return $this->wrap($this->table); }

    private function wrap(string $identifier): string
    {
        $identifier = trim($identifier);
        if ($identifier === '*') return '*';
        if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*(?:\.[a-zA-Z_][a-zA-Z0-9_]*)*)\s+as\s+([a-zA-Z_][a-zA-Z0-9_]*)$/i', $identifier, $matches)) {
            return $this->wrap($matches[1]) . ' AS `' . $matches[2] . '`';
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(?:\.[a-zA-Z_][a-zA-Z0-9_]*)*$/', $identifier)) {
            throw new InvalidArgumentException('Invalid SQL identifier: ' . $identifier);
        }
        return implode('.', array_map(static fn ($part) => '`' . $part . '`', explode('.', $identifier)));
    }
}
