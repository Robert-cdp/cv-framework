<?php

declare(strict_types=1);

namespace CV\System\Database\Connections;

use CV\System\Database\Exceptions\ConnectionException;
use PDO;
use PDOException;
use Throwable;

final class ConnectionFactory
{
    public function create(array $config): Connection
    {
        $driver = strtolower((string) ($config['driver'] ?? 'mysql'));
        if ($driver !== 'mysql') {
            throw new ConnectionException("Unsupported database driver: {$driver}. Only MySQL/MariaDB is currently supported.");
        }

        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? 3306);
        $database = (string) ($config['database'] ?? '');
        $charset = (string) ($config['charset'] ?? 'utf8mb4');
        if ($database === '') {
            throw new ConnectionException('The database name is required for the MySQL connection.');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            throw new ConnectionException('Invalid database charset.');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
        $options = (array) ($config['options'] ?? []);
        $options[PDO::ATTR_ERRMODE] = PDO::ERRMODE_EXCEPTION;
        $options[PDO::ATTR_DEFAULT_FETCH_MODE] = PDO::FETCH_ASSOC;
        $options[PDO::ATTR_EMULATE_PREPARES] = false;

        try {
            $pdo = new PDO(
                $dsn,
                (string) ($config['username'] ?? ''),
                (string) ($config['password'] ?? ''),
                $options
            );
        } catch (PDOException $exception) {
            throw new ConnectionException('Unable to connect to the database: ' . $exception->getMessage(), 0, $exception);
        } catch (Throwable $exception) {
            throw new ConnectionException('Unable to initialize the database connection.', 0, $exception);
        }

        return new Connection($pdo, (string) ($config['prefix'] ?? ''));
    }
}
