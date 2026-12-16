<?php

declare(strict_types=1);

namespace CV\System\Environment;

use CV\System\Environment\Contracts\EnvironmentInterface;

/**
 * Static convenience API for environment access.
 * The underlying Environment instance can also be injected directly.
 */
final class Env
{
    private static ?EnvironmentInterface $environment = null;

    public static function use(EnvironmentInterface $environment): void
    {
        self::$environment = $environment;
    }

    public static function load(string $path, bool $override = false): bool
    {
        return self::instance()->load($path, $override);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::instance()->get($key, $default);
    }

    public static function raw(string $key): ?string
    {
        return self::instance()->raw($key);
    }

    public static function has(string $key): bool
    {
        return self::instance()->has($key);
    }

    public static function set(string $key, string|int|float|bool|null $value, bool $putenv = true): void
    {
        self::instance()->set($key, $value, $putenv);
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::instance()->all();
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        return self::instance()->getBool($key, $default);
    }

    public static function getInt(string $key, ?int $default = null): ?int
    {
        return self::instance()->getInt($key, $default);
    }

    public static function getFloat(string $key, ?float $default = null): ?float
    {
        return self::instance()->getFloat($key, $default);
    }

    public static function getString(string $key, ?string $default = null): ?string
    {
        return self::instance()->getString($key, $default);
    }

    public static function reset(): void
    {
        self::$environment = null;
    }

    private static function instance(): EnvironmentInterface
    {
        return self::$environment ??= new Environment();
    }
}
