<?php

declare(strict_types=1);

namespace CV\System\Configuration;

use CV\System\Configuration\Contracts\ConfigurationInterface;
use CV\System\Configuration\Exceptions\ConfigurationException;
use CV\System\Configuration\Loaders\PhpFileLoader;
use CV\System\Configuration\Repository\ConfigurationRepository;

final class Configuration implements ConfigurationInterface
{
    private readonly ConfigurationRepository $repository;
    private readonly PhpFileLoader $loader;
    private ?string $directory = null;

    public function __construct(?PhpFileLoader $loader = null, ?ConfigurationRepository $repository = null)
    {
        $this->loader = $loader ?? new PhpFileLoader();
        $this->repository = $repository ?? new ConfigurationRepository();
    }

    public function load(string $directory): void
    {
        $real = realpath($directory);
        if ($real === false || !is_dir($real) || !is_readable($real)) {
            throw new ConfigurationException('Configuration directory does not exist or is unreadable: ' . $directory);
        }

        $items = [];
        $files = glob($real . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files, SORT_STRING);
        foreach ($files as $file) {
            $name = basename($file, '.php');
            if ($name === '' || str_contains($name, '.')) {
                throw new ConfigurationException('Invalid configuration filename: ' . basename($file));
            }
            $items[$name] = $this->loader->load($file);
        }

        $this->repository->replace($items);
        $this->directory = $real;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->repository->get($key, $default);
    }

    public function set(string $key, mixed $value): void
    {
        $this->repository->set($key, $value);
    }

    public function has(string $key): bool
    {
        return $this->repository->has($key);
    }

    public function all(): array
    {
        return $this->repository->all();
    }

    public function directory(): ?string
    {
        return $this->directory;
    }

    public function reload(): void
    {
        if ($this->directory === null) {
            throw new ConfigurationException('Configuration has not been loaded yet.');
        }
        $this->load($this->directory);
    }
}
