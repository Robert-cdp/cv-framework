<?php

declare(strict_types=1);

namespace CV\System\Database\Contracts;

use CV\System\Database\Query\QueryBuilder;

interface QueryBuilderInterface
{
    public function select(string|array $columns = ['*']): self;
    public function where(string $column, mixed $operator, mixed $value = null, string $boolean = 'and'): self;
    public function orWhere(string $column, mixed $operator, mixed $value = null): self;
    public function whereIn(string $column, array $values, string $boolean = 'and', bool $not = false): self;
    public function whereNull(string $column, string $boolean = 'and', bool $not = false): self;
    public function orderBy(string $column, string $direction = 'asc'): self;
    public function limit(int $limit): self;
    public function offset(int $offset): self;
    public function get(): array;
    public function first(): ?array;
    public function insert(array $values): string|false;
    public function update(array $values): int;
    public function delete(): int;
}
