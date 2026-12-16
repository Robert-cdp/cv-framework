<?php

declare(strict_types=1);

namespace CV\System\Database\ORM;

use CV\System\Database\Contracts\ConnectionInterface;
use CV\System\Database\Query\QueryBuilder;

final class ModelQuery
{
    private QueryBuilder $query;

    /** @param class-string<Model> $modelClass */
    public function __construct(private readonly string $modelClass, ConnectionInterface $connection)
    {
        $model = new $modelClass();
        $this->query = $connection->table($model->getTable());
    }

    public function select(string|array $columns): self { $this->query->select($columns); return $this; }
    public function where(string $column, mixed $operator, mixed $value = null): self
    {
        func_num_args() === 2 ? $this->query->where($column, $operator) : $this->query->where($column, $operator, $value);
        return $this;
    }
    public function orWhere(string $column, mixed $operator, mixed $value = null): self
    {
        func_num_args() === 2 ? $this->query->orWhere($column, $operator) : $this->query->orWhere($column, $operator, $value);
        return $this;
    }
    public function whereIn(string $column, array $values): self { $this->query->whereIn($column, $values); return $this; }
    public function whereNull(string $column): self { $this->query->whereNull($column); return $this; }
    public function whereNotNull(string $column): self { $this->query->whereNull($column, 'and', true); return $this; }
    public function orderBy(string $column, string $direction = 'asc'): self { $this->query->orderBy($column, $direction); return $this; }
    public function latest(string $column = 'created_at'): self { return $this->orderBy($column, 'desc'); }
    public function oldest(string $column = 'created_at'): self { return $this->orderBy($column, 'asc'); }
    public function limit(int $limit): self { $this->query->limit($limit); return $this; }
    public function offset(int $offset): self { $this->query->offset($offset); return $this; }

    public function get(): ModelCollection
    {
        $class = $this->modelClass;
        return new ModelCollection(array_map(static fn (array $row) => $class::newFromDatabase($row), $this->query->get()));
    }

    public function first(): ?Model
    {
        $row = $this->query->first();
        if ($row === null) return null;
        $class = $this->modelClass;
        return $class::newFromDatabase($row);
    }

    public function find(mixed $id): ?Model
    {
        $class = $this->modelClass;
        $model = new $class();
        return $this->where($model->getKeyName(), $id)->first();
    }

    public function count(): int { return $this->query->count(); }
    public function exists(): bool { return $this->query->exists(); }
    public function update(array $values): int { return $this->query->update($values); }
    public function delete(): int { return $this->query->delete(); }
    public function toSql(): string { return $this->query->toSql(); }
    public function getBindings(): array { return $this->query->getBindings(); }
    public function toBase(): QueryBuilder { return $this->query; }
}
