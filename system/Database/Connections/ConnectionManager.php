<?php

declare(strict_types=1);

namespace CV\System\Database\Connections;

use CV\System\Configuration\Contracts\ConfigurationInterface;
use CV\System\Database\Contracts\ConnectionInterface;
use CV\System\Database\Exceptions\ConnectionException;

final class ConnectionManager
{
    /** @var array<string, ConnectionInterface> */
    private array $connections = [];
    private string $default;

    public function __construct(
        private readonly ConfigurationInterface $configuration,
        private readonly ConnectionFactory $factory = new ConnectionFactory()
    ) {
        $this->default = (string) $configuration->get('database.default', 'mysql');
    }

    public function connection(?string $name = null): ConnectionInterface
    {
        $name ??= $this->default;
        if (isset($this->connections[$name])) return $this->connections[$name];

        $config = $this->configuration->get('database.connections.' . $name);
        if (!is_array($config)) throw new ConnectionException("Database connection [{$name}] is not configured.");
        return $this->connections[$name] = $this->factory->create($config);
    }

    public function defaultConnection(): ConnectionInterface { return $this->connection(); }

    public function setDefaultConnection(string $name): void
    {
        $connections = $this->configuration->get('database.connections', []);
        if (!array_key_exists($name, $connections)) throw new ConnectionException("Database connection [{$name}] is not configured.");
        $this->default = $name;
    }

    public function getDefaultConnectionName(): string { return $this->default; }

    public function disconnect(?string $name = null): void
    {
        $name ??= $this->default;
        unset($this->connections[$name]);
    }

    public function purge(?string $name = null): ConnectionInterface
    {
        $this->disconnect($name);
        return $this->connection($name);
    }

    public function disconnectAll(): void { $this->connections = []; }

    /** @return array<string, ConnectionInterface> */
    public function getConnections(): array { return $this->connections; }
}
