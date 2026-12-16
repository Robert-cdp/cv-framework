<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Contracts;

interface ModelInterface
{
    public function getKey(): mixed;
    public function getTable(): string;
    public function getAttributes(): array;
    public function toArray(): array;
    public function save(): bool;
    public function delete(): bool;
}
