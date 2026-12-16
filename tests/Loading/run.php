<?php

declare(strict_types=1);

use CV\System\Loading\ClassLoader;
use CV\System\Loading\Exceptions\InvalidClassMapException;
use CV\System\Loading\Exceptions\InvalidNamespaceException;

$root = dirname(__DIR__, 2);
require_once $root . '/system/Loading/bootstrap.php';

$temporary = sys_get_temp_dir() . '/cv-loading-' . bin2hex(random_bytes(5));
mkdir($temporary . '/src/Example', 0777, true);
mkdir($temporary . '/mapped', 0777, true);

file_put_contents($temporary . '/src/Service.php', <<<'SOURCE'
<?php
namespace Example;
final class Service { public function value(): string { return 'psr4'; } }
SOURCE);

file_put_contents($temporary . '/mapped/Direct.php', <<<'SOURCE'
<?php
namespace Legacy;
final class Direct {}
SOURCE);

try {
    $loader = new ClassLoader($root, debug: true);
    $loader->addPsr4('Example\\', $temporary . '/src');
    $loader->addClassMap(['Legacy\\Direct' => $temporary . '/mapped/Direct.php']);
    $loader->register();

    if (!class_exists(Example\Service::class) || (new Example\Service())->value() !== 'psr4') {
        throw new RuntimeException('PSR-4 loading test failed.');
    }
    if (!class_exists(Legacy\Direct::class)) {
        throw new RuntimeException('Class map loading test failed.');
    }

    $loader->findFile(Example\Service::class);
    $stats = $loader->statistics()->snapshot();
    if ($stats['requests'] < 3 || $stats['cache_hits'] < 1 || $stats['loaded'] < 2) {
        throw new RuntimeException('Loader statistics test failed: ' . json_encode($stats));
    }

    $loader->addPsr4('Example\\Sub\\', $temporary . '/src/Example');
    if (count($loader->namespaceConflicts()) !== 1) {
        throw new RuntimeException('Namespace overlap diagnostics test failed.');
    }

    try {
        $loader->addClassMap(['Legacy\\Direct' => $temporary . '/another.php']);
        throw new RuntimeException('Class map conflict was not rejected.');
    } catch (InvalidClassMapException) {
        // Expected.
    }

    try {
        $loader->addPsr4('Invalid Prefix\\', $temporary . '/src');
        throw new RuntimeException('Invalid namespace prefix was not rejected.');
    } catch (InvalidNamespaceException) {
        // Expected.
    }

    if ($loader->findFile('Example\\..\\Outside') !== null) {
        throw new RuntimeException('Invalid class-name traversal was not rejected.');
    }

    $report = $loader->performanceReport();
    if (!array_key_exists('resolution_time_ns', $report) || !array_key_exists('resolved_cache_entries', $report)) {
        throw new RuntimeException('Performance report is incomplete.');
    }

    $issues = $loader->validateClassMap();
    if ($issues !== []) {
        throw new RuntimeException('Class declaration validation failed: ' . json_encode($issues));
    }

    $loader->unregister();
    echo "Loading subsystem tests passed.\n";
} finally {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($temporary, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    if (is_dir($temporary)) {
        rmdir($temporary);
    }
}
