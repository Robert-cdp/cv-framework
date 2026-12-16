<?php

declare(strict_types=1);

namespace CV\System\Configuration\Contracts;

interface ConfigurationInterface
{
    public function get(string $key, mixed $default = null): mixed;
    public function set(string $key, mixed $value): void;
    public function has(string $key): bool;
    public function all(): array;
    public function load(string $directory): void;
}
