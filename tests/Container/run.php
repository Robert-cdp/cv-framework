<?php

declare(strict_types=1);

use CV\System\Container\Container;
use CV\System\Container\Exceptions\CircularDependencyException;

$root = dirname(__DIR__, 2);
require_once $root . '/system/Container/bootstrap.php';

interface LoggerContract { public function log(): string; }
final class TestLogger implements LoggerContract { public function log(): string { return 'logged'; } }
final class ServiceA { public function __construct(public LoggerContract $logger) {} }
final class ServiceB { public function __construct(public ServiceC $service) {} }
final class ServiceC { public function __construct(public ServiceB $service) {} }
final class Greeter { public function greet(string $name, LoggerContract $logger): string { return 'hello ' . $name . ':' . $logger->log(); } }

$container = new Container();
$container->bind(LoggerContract::class, TestLogger::class);
$service = $container->make(ServiceA::class);
if (!$service->logger instanceof TestLogger) throw new RuntimeException('Interface autowiring failed.');

$container->singleton('logger', TestLogger::class);
if ($container->make('logger') !== $container->make('logger')) throw new RuntimeException('Singleton lifetime failed.');

$container->bind('transient', TestLogger::class);
if ($container->make('transient') === $container->make('transient')) throw new RuntimeException('Transient lifetime failed.');

$container->scoped('scoped', TestLogger::class);
$first = $container->make('scoped');
if ($first !== $container->make('scoped')) throw new RuntimeException('Scoped lifetime failed.');
$container->flushScoped();
if ($first === $container->make('scoped')) throw new RuntimeException('Scoped reset failed.');

$container->alias('logger', 'log');
if (!$container->make('log') instanceof TestLogger) throw new RuntimeException('Alias resolution failed.');

$result = $container->call([Greeter::class, 'greet'], ['name' => 'CV']);
if ($result !== 'hello CV:logged') throw new RuntimeException('Method injection failed: ' . $result);

try {
    $container->make(ServiceB::class);
    throw new RuntimeException('Circular dependency was not detected.');
} catch (CircularDependencyException) {
}

echo "Container subsystem tests passed.\n";
