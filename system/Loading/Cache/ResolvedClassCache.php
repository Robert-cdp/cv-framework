<?php

declare(strict_types=1);

namespace CV\System\Loading\Cache;

final class ResolvedClassCache
{
    /** @var array<string, string|null> */
    private array $items = [];

    public function has(string $class): bool
    {
        return array_key_exists($class, $this->items);
    }

    public function get(string $class): ?string
    {
        return $this->items[$class] ?? null;
    }

    public function set(string $class, ?string $file): void
    {
        $this->items[$class] = $file;
    }

    public function forget(string $class): void
    {
        unset($this->items[$class]);
    }

    public function clear(): void
    {
        $this->items = [];
    }

    public function count(): int
    {
        return count($this->items);
    }
}
