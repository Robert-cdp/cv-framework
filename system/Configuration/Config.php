<?php

declare(strict_types=1);

namespace CV\System\Configuration;

use CV\System\Configuration\Contracts\ConfigurationInterface;

final class Config
{
    private static ?ConfigurationInterface $configuration = null;

    public static function use(ConfigurationInterface $configuration): void
    {
        self::$configuration = $configuration;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::instance()->get($key, $default);
    }

    public static function set(string $key, mixed $value): void
    {
        self::instance()->set($key, $value);
    }

    public static function has(string $key): bool
    {
        return self::instance()->has($key);
    }

    public static function all(): array
    {
        return self::instance()->all();
    }

    public static function reset(): void
    {
        self::$configuration = null;
    }

    private static function instance(): ConfigurationInterface
    {
        return self::$configuration ??= new Configuration();
    }
}
