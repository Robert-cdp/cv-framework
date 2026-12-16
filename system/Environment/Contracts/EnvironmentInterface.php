<?php

declare(strict_types=1);

namespace CV\System\Environment\Contracts;

interface EnvironmentInterface
{
    public function load(string $path, bool $override = false): bool;
    public function get(string $key, mixed $default = null): mixed;
    public function raw(string $key): ?string;
    public function has(string $key): bool;
    public function set(string $key, string|int|float|bool|null $value, bool $putenv = true): void;
    public function getBool(string $key, bool $default = false): bool;
    public function getInt(string $key, ?int $default = null): ?int;
    public function getFloat(string $key, ?float $default = null): ?float;
    public function getString(string $key, ?string $default = null): ?string;

    /** @return array<string, mixed> */
    public function all(): array;

    public function clearLoaded(): void;
}
