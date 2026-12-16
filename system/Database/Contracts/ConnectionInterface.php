<?php

declare(strict_types=1);

namespace CV\System\Database\Contracts;

use CV\System\Database\Query\QueryBuilder;
use PDO;

interface ConnectionInterface
{
    public function getPdo(): PDO;
    public function select(string $sql, array $bindings = []): array;
    public function statement(string $sql, array $bindings = []): int;
    public function insert(string $sql, array $bindings = []): string|false;
    public function lastInsertId(): string|false;
    public function beginTransaction(): void;
    public function commit(): void;
    public function rollBack(): void;
    public function transaction(callable $callback): mixed;
    public function transactionLevel(): int;
    public function table(string $table): QueryBuilder;
}
