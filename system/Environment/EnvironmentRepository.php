<?php

declare(strict_types=1);

namespace CV\System\Environment;

/**
 * Stores values loaded from environment files while respecting the real
 * process environment as the highest-priority source.
 */
final class EnvironmentRepository
{
    /** @var array<string, string> */
    private array $loaded = [];

    /** @param array<string, string> $values */
    public function load(array $values, bool $override = false): void
    {
        foreach ($values as $key => $value) {
            if (!$override && $this->existsInProcess($key)) {
                continue;
            }

            $this->loaded[$key] = $value;
            $_ENV[$key] = $value;
            $_SERVER[$key] ??= $value;

            if ($override || getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->raw($key);

        if ($value === null) {
            return $default;
        }

        return EnvironmentValue::cast($value);
    }

    public function raw(string $key): ?string
    {
        $processValue = getenv($key);

        if ($processValue !== false) {
            return (string) $processValue;
        }

        if (array_key_exists($key, $_ENV) && $_ENV[$key] !== null) {
            return $this->stringify($_ENV[$key]);
        }

        if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== null) {
            return $this->stringify($_SERVER[$key]);
        }

        return $this->loaded[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return $this->raw($key) !== null || array_key_exists($key, $this->loaded);
    }

    public function set(string $key, string|int|float|bool|null $value, bool $putenv = true): void
    {
        $normalized = EnvironmentValue::stringify($value);
        $this->loaded[$key] = $normalized;
        $_ENV[$key] = $normalized;
        $_SERVER[$key] = $normalized;

        if ($putenv) {
            putenv($key . '=' . $normalized);
        }
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $process = getenv();
        $processKeys = is_array($process) ? array_keys($process) : [];

        $keys = array_unique(array_merge(
            array_keys($this->loaded),
            array_keys($_ENV),
            array_keys($_SERVER),
            $processKeys
        ));

        $values = [];

        foreach ($keys as $key) {
            if (is_string($key) && $this->has($key)) {
                $values[$key] = $this->get($key);
            }
        }

        return $values;
    }

    public function clearLoaded(): void
    {
        $this->loaded = [];
    }

    private function existsInProcess(string $key): bool
    {
        return getenv($key) !== false
            || array_key_exists($key, $_ENV)
            || array_key_exists($key, $_SERVER);
    }

    private function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return null;
    }
}
