<?php

declare(strict_types=1);

use CV\System\Configuration\Configuration;
use CV\System\Database\Connections\ConnectionFactory;
use CV\System\Database\Connections\ConnectionManager;
use CV\System\Database\Contracts\ConnectionInterface;
use CV\System\Database\Exceptions\ConnectionException;
use CV\System\Database\Query\QueryBuilder;

$root = dirname(__DIR__, 2);
require_once $root . '/system/Loading/bootstrap.php';
$loader = new CV\System\Loading\ClassLoader($root);
$loader->register();

$fake = new class implements ConnectionInterface {
    public array $last = [];
    public function getPdo(): \PDO { throw new LogicException('Not used in builder unit tests.'); }
    public function select(string $sql, array $bindings = []): array { $this->last = [$sql, $bindings]; return [['aggregate' => 3, 'id' => 7]]; }
    public function statement(string $sql, array $bindings = []): int { $this->last = [$sql, $bindings]; return 1; }
    public function insert(string $sql, array $bindings = []): string|false { $this->last = [$sql, $bindings]; return '15'; }
    public function lastInsertId(): string|false { return '15'; }
    public function beginTransaction(): void {}
    public function commit(): void {}
    public function rollBack(): void {}
    public function transaction(callable $callback): mixed { return $callback($this); }
    public function transactionLevel(): int { return 0; }
    public function table(string $table): QueryBuilder { return (new QueryBuilder($this))->from($table); }
};

try {
    $query = $fake->table('users')
        ->select(['id', 'name'])
        ->where('active', 1)
        ->orWhere('role', 'admin')
        ->whereIn('id', [2, 3])
        ->whereNull('deleted_at')
        ->orderBy('name', 'desc')
        ->limit(10)
        ->offset(20);

    $expectedSql = 'SELECT `id`, `name` FROM `users` WHERE `active` = ? OR `role` = ? AND `id` IN (?, ?) AND `deleted_at` IS NULL ORDER BY `name` DESC LIMIT 10 OFFSET 20';
    if ($query->toSql() !== $expectedSql) throw new RuntimeException('Query SQL compilation failed: ' . $query->toSql());
    if ($query->getBindings() !== [1, 'admin', 2, 3]) throw new RuntimeException('Query bindings compilation failed.');

    $query->update(['active' => 0]);
    if (!str_starts_with($fake->last[0], 'UPDATE `users` SET `active` = ? WHERE')) throw new RuntimeException('Update SQL compilation failed.');
    if ($fake->last[1][0] !== 0) throw new RuntimeException('Update bindings order failed.');

    $fake->table('users')->insert(['name' => 'Ada', 'active' => 1]);
    if (!str_starts_with($fake->last[0], 'INSERT INTO `users`')) throw new RuntimeException('Insert SQL compilation failed.');

    try {
        $fake->table('users')->where('id; DROP TABLE users', 7)->toSql();
        throw new RuntimeException('Unsafe identifiers must be rejected.');
    } catch (InvalidArgumentException) {
        // Expected.
    }

    $fake->table('users')->where('id', 7)->delete();
    if ($fake->last[0] !== 'DELETE FROM `users` WHERE `id` = ?') throw new RuntimeException('Delete SQL compilation failed.');

    $configuration = new Configuration();
    $configuration->set('database.default', 'mysql');
    $configuration->set('database.connections.mysql', ['driver' => 'mysql', 'database' => 'test']);
    $configuration->set('database.connections.secondary', ['driver' => 'mysql', 'database' => 'secondary']);
    $manager = new ConnectionManager($configuration);
    if ($manager->getConnections() !== []) throw new RuntimeException('Connections should be opened lazily.');
    if ($manager->getDefaultConnectionName() !== 'mysql') throw new RuntimeException('Default connection selection failed.');
    $manager->setDefaultConnection('secondary');
    if ($manager->getDefaultConnectionName() !== 'secondary') throw new RuntimeException('Changing default connection failed.');

    try {
        (new ConnectionFactory())->create(['driver' => 'sqlite', 'database' => ':memory:']);
        throw new RuntimeException('Unsupported drivers must be rejected.');
    } catch (ConnectionException) {
        // Expected: only MySQL/MariaDB is supported in this release.
    }

    try {
        $manager->connection('missing');
        throw new RuntimeException('Missing named connections must fail.');
    } catch (ConnectionException) {
        // Expected.
    }

    echo "Database subsystem tests passed.\n";
} finally {
    $loader->unregister();
}
