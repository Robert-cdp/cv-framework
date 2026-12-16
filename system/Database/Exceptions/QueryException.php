<?php

declare(strict_types=1);

namespace CV\System\Database\Exceptions;

final class QueryException extends DatabaseException
{
    public function __construct(string $message, private readonly string $sql, private readonly array $bindings = [], ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function sql(): string { return $this->sql; }
    public function bindings(): array { return $this->bindings; }
}
