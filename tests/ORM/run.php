<?php

declare(strict_types=1);

use CV\System\Database\Contracts\ConnectionInterface;
use CV\System\Database\ORM\Exceptions\MassAssignmentException;
use CV\System\Database\ORM\Model;
use CV\System\Database\ORM\ModelCollection;
use CV\System\Database\Query\QueryBuilder;

$root = dirname(__DIR__, 2);
require_once $root . '/system/Loading/bootstrap.php';
$loader = new CV\System\Loading\ClassLoader($root);
$loader->register();

final class OrmFakeConnection implements ConnectionInterface
{
    public array $last = [];
    public array $rows = [
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'secret', 'active' => 1],
        ['id' => 2, 'name' => 'Grace', 'email' => 'grace@example.com', 'password' => 'hidden', 'active' => 0],
    ];
    public function getPdo(): PDO { throw new LogicException('PDO is not used in ORM unit tests.'); }
    public function select(string $sql, array $bindings = []): array { $this->last = [$sql, $bindings]; return $this->rows; }
    public function statement(string $sql, array $bindings = []): int { $this->last = [$sql, $bindings]; return 1; }
    public function insert(string $sql, array $bindings = []): string|false { $this->last = [$sql, $bindings]; return '21'; }
    public function lastInsertId(): string|false { return '21'; }
    public function beginTransaction(): void {}
    public function commit(): void {}
    public function rollBack(): void {}
    public function transaction(callable $callback): mixed { return $callback($this); }
    public function transactionLevel(): int { return 0; }
    public function table(string $table): QueryBuilder { return (new QueryBuilder($this))->from($table); }
}

final class OrmTestUser extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'active'];
    protected array $hidden = ['password'];
    protected array $casts = ['id' => 'integer', 'active' => 'boolean'];
    protected bool $timestamps = false;
}

try {
    $connection = new OrmFakeConnection();
    Model::setConnectionResolver(static fn (?string $name = null): ConnectionInterface => $connection);

    $users = OrmTestUser::all();
    if (!$users instanceof ModelCollection || count($users) !== 2) throw new RuntimeException('Model::all hydration failed.');
    if ($users[0]->name !== 'Ada' || $users[0]->id !== 1 || $users[0]->active !== true) throw new RuntimeException('Attribute access or casts failed.');
    if (array_key_exists('password', $users[0]->toArray())) throw new RuntimeException('Hidden attributes must not be serialized.');

    $query = OrmTestUser::where('active', 1)->orderBy('name')->limit(5);
    if ($query->toSql() !== 'SELECT * FROM `users` WHERE `active` = ? ORDER BY `name` ASC LIMIT 5') throw new RuntimeException('Model query compilation failed.');
    if ($query->getBindings() !== [1]) throw new RuntimeException('Model query bindings failed.');

    $created = OrmTestUser::create(['name' => 'Lin', 'email' => 'lin@example.com', 'active' => true]);
    if (!$created->exists() || $created->getKey() !== 21) throw new RuntimeException('Model create failed.');
    if (!str_starts_with($connection->last[0], 'INSERT INTO `users`')) throw new RuntimeException('Model insert SQL failed.');

    $user = OrmTestUser::newFromDatabase(['id' => 7, 'name' => 'Old', 'email' => 'old@example.com', 'active' => 0]);
    $user->update(['name' => 'New']);
    if (!str_starts_with($connection->last[0], 'UPDATE `users` SET `name` = ?')) throw new RuntimeException('Model update SQL failed.');
    if ($connection->last[1] !== ['New', 7]) throw new RuntimeException('Model update bindings failed.');

    try {
        (new OrmTestUser())->fill(['password' => 'unsafe']);
        throw new RuntimeException('Mass assignment protection failed.');
    } catch (MassAssignmentException) {
        // Expected.
    }

    echo "ORM subsystem tests passed.\n";
} finally {
    $loader->unregister();
}
