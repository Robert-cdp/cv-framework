<?php

declare(strict_types=1);

namespace CV\System\Database\Connections;

use CV\System\Database\Contracts\ConnectionInterface;
use CV\System\Database\Exceptions\QueryException;
use CV\System\Database\Query\QueryBuilder;
use PDO;
use Throwable;

final class Connection implements ConnectionInterface
{
    private int $transactions = 0;

    public function __construct(private PDO $pdo, private readonly string $prefix = '')
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    public function getPdo(): PDO { return $this->pdo; }
    public function getPrefix(): string { return $this->prefix; }

    public function select(string $sql, array $bindings = []): array
    {
        try {
            $statement = $this->pdo->prepare($this->applyPrefix($sql));
            $statement->execute(array_values($bindings));
            return $statement->fetchAll();
        } catch (Throwable $exception) {
            throw new QueryException($exception->getMessage(), $sql, $bindings, $exception);
        }
    }

    public function statement(string $sql, array $bindings = []): int
    {
        try {
            $statement = $this->pdo->prepare($this->applyPrefix($sql));
            $statement->execute(array_values($bindings));
            return $statement->rowCount();
        } catch (Throwable $exception) {
            throw new QueryException($exception->getMessage(), $sql, $bindings, $exception);
        }
    }

    public function insert(string $sql, array $bindings = []): string|false
    {
        $this->statement($sql, $bindings);
        return $this->lastInsertId();
    }

    public function lastInsertId(): string|false { return $this->pdo->lastInsertId(); }

    public function beginTransaction(): void
    {
        if ($this->transactions === 0) {
            $this->pdo->beginTransaction();
        } else {
            $this->pdo->exec('SAVEPOINT cv_transaction_' . $this->transactions);
        }
        $this->transactions++;
    }

    public function commit(): void
    {
        if ($this->transactions < 1) throw new \LogicException('No active transaction to commit.');
        $this->transactions--;
        if ($this->transactions === 0) $this->pdo->commit();
        else $this->pdo->exec('RELEASE SAVEPOINT cv_transaction_' . $this->transactions);
    }

    public function rollBack(): void
    {
        if ($this->transactions < 1) throw new \LogicException('No active transaction to roll back.');
        $this->transactions--;
        if ($this->transactions === 0) $this->pdo->rollBack();
        else $this->pdo->exec('ROLLBACK TO SAVEPOINT cv_transaction_' . $this->transactions);
    }

    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($this->transactions > 0) $this->rollBack();
            throw $exception;
        }
    }

    public function transactionLevel(): int { return $this->transactions; }

    public function table(string $table): QueryBuilder
    {
        return (new QueryBuilder($this))->from($table);
    }

    private function applyPrefix(string $sql): string
    {
        if ($this->prefix === '') return $sql;
        // Prefix only simple table identifiers following SQL table keywords.
        return preg_replace_callback('/\b(FROM|JOIN|UPDATE|INTO)\s+`?([a-zA-Z_][a-zA-Z0-9_]*)`?/i', function (array $match): string {
            $table = $match[2];
            if (str_starts_with($table, $this->prefix)) return $match[1] . ' `' . $table . '`';
            return $match[1] . ' `' . $this->prefix . $table . '`';
        }, $sql) ?? $sql;
    }
}
