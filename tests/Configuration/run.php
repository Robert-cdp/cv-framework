<?php

declare(strict_types=1);

use CV\System\Configuration\Config;
use CV\System\Configuration\Configuration;

$root = dirname(__DIR__, 2);
require_once $root . '/system/Loading/bootstrap.php';
$loader = new CV\System\Loading\ClassLoader($root);
$loader->register();
require_once $root . '/system/Helpers/functions.php';
$temp = sys_get_temp_dir() . '/cv-config-' . bin2hex(random_bytes(5));
mkdir($temp . '/config', 0777, true);
file_put_contents($temp . '/config/app.php', "<?php\nreturn ['name' => env('APP_NAME', 'CV'), 'debug' => env('APP_DEBUG', false), 'nested' => ['value' => 42]];\n");
file_put_contents($temp . '/config/database.php', "<?php\nreturn ['default' => 'mysql', 'connections' => ['mysql' => ['driver' => 'mysql']]];\n");

try {
    $environment = new CV\System\Environment\Environment();
    $environment->set('APP_NAME', 'Configuration Test');
    CV\System\Environment\Env::use($environment);

    $config = new Configuration();
    $config->load($temp . '/config');

    if ($config->get('app.name') !== 'Configuration Test') throw new RuntimeException('env() was not resolved in config files.');
    if ($config->get('app.nested.value') !== 42) throw new RuntimeException('Nested configuration lookup failed.');
    if ($config->get('database.default') !== 'mysql') throw new RuntimeException('Configuration file loading failed.');
    if ($config->get('missing.key', 'fallback') !== 'fallback') throw new RuntimeException('Default value failed.');
    if (!$config->has('app.debug')) throw new RuntimeException('Configuration existence check failed.');

    $config->set('app.nested.value', 99);
    if ($config->get('app.nested.value') !== 99) throw new RuntimeException('Configuration mutation failed.');

    Config::use($config);
    if (Config::get('database.default') !== 'mysql') throw new RuntimeException('Static Config API failed.');

    echo "Configuration subsystem tests passed.\n";
} finally {
    Config::reset();
    CV\System\Environment\Env::reset();
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    rmdir($temp);
    $loader->unregister();
}
