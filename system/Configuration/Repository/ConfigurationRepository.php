<?php

declare(strict_types=1);

namespace CV\System\Configuration\Repository;

use CV\System\Configuration\Exceptions\ConfigurationNotFoundException;

final class ConfigurationRepository
{
    public function __construct(private array $items = [])
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($key === '') {
            return $this->items;
        }

        $value = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        if ($key === '') {
            throw new ConfigurationNotFoundException('Configuration key cannot be empty.');
        }
        $segments = explode('.', $key);
        $target =& $this->items;
        foreach ($segments as $segment) {
            if ($segment === '') {
                throw new ConfigurationNotFoundException('Configuration key contains an empty segment: ' . $key);
            }
            if (!isset($target[$segment]) || !is_array($target[$segment])) {
                $target[$segment] = [];
            }
            $target =& $target[$segment];
        }
        $target = $value;
    }

    public function has(string $key): bool
    {
        $marker = new \stdClass();
        return $this->get($key, $marker) !== $marker;
    }

    public function all(): array
    {
        return $this->items;
    }

    public function replace(array $items): void
    {
        $this->items = $items;
    }
}
