<?php

declare(strict_types=1);

namespace CV\System\Environment;

use CV\System\Environment\Contracts\EnvironmentInterface;

final class Environment implements EnvironmentInterface
{
    public function __construct(
        private readonly EnvironmentRepository $repository = new EnvironmentRepository(),
        private readonly DotenvLoader $loader = new DotenvLoader()
    ) {
    }

    /** Load a dotenv file. Returns false if it does not exist. */
    public function load(string $path, bool $override = false): bool
    {
        $values = $this->loader->load($path, $override);

        if ($values === false) {
            return false;
        }

        $this->repository->load($values, $override);
        return true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->repository->get($key, $default);
    }

    public function raw(string $key): ?string
    {
        return $this->repository->raw($key);
    }

    public function has(string $key): bool
    {
        return $this->repository->has($key);
    }

    public function set(string $key, string|int|float|bool|null $value, bool $putenv = true): void
    {
        $this->repository->set($key, $value, $putenv);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->repository->all();
    }

    public function clearLoaded(): void
    {
        $this->repository->clearLoaded();
    }

    public function getBool(string $key, bool $default = false): bool
    {
        return EnvironmentValue::toBool($this->get($key, $default), $default);
    }

    public function getInt(string $key, ?int $default = null): ?int
    {
        return EnvironmentValue::toInt($this->get($key), $default);
    }

    public function getFloat(string $key, ?float $default = null): ?float
    {
        return EnvironmentValue::toFloat($this->get($key), $default);
    }

    public function getString(string $key, ?string $default = null): ?string
    {
        $value = $this->get($key, $default);
        return $value === null ? null : (string) $value;
    }
}
