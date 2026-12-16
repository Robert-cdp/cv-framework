<?php

declare(strict_types=1);

use CV\System\Core\Application;
use CV\System\Environment\Contracts\EnvironmentInterface;
use CV\System\Configuration\Contracts\ConfigurationInterface;
use CV\System\Http\Request;
use CV\System\Loading\ClassLoader;
use CV\System\Routing\Router;
use CV\System\Database\Connections\ConnectionManager;

$root = dirname(__DIR__, 2);
require_once $root . '/system/Loading/bootstrap.php';

$temporary = sys_get_temp_dir() . '/cv-application-' . bin2hex(random_bytes(5));
mkdir($temporary . '/routes', 0777, true);
mkdir($temporary . '/config', 0777, true);
file_put_contents($temporary . '/.env', "APP_NAME=CV Test\nAPP_DEBUG=false\nAPP_VERSION=9.8.7\n");
file_put_contents($temporary . '/config/app.php', "<?php\nreturn ['name' => env('APP_NAME', 'Default'), 'debug' => env('APP_DEBUG', false)];\n");
file_put_contents($temporary . '/routes/web.php', <<<'ROUTES'
<?php

use CV\System\Facades\Route;

Route::get('/health', static fn () => ['status' => 'ok']);
ROUTES);

try {
    $loader = new ClassLoader($root, debug: true);
    $loader->register();

    $app = Application::create($temporary, [
        'routes' => ['routes/web.php'],
    ], $loader);

    if (!$app->isBooted()) {
        throw new RuntimeException('Application did not boot.');
    }

    if ($app->environment()->getString('APP_NAME') !== 'CV Test') {
        throw new RuntimeException('Environment was not loaded by Application.');
    }
    if ($app->configuration()->get('app.name') !== 'CV Test') {
        throw new RuntimeException('Configuration was not loaded after Environment.');
    }

    if (!$app->container()->has(EnvironmentInterface::class)) {
        throw new RuntimeException('Environment contract was not registered in Container.');
    }
    if (!$app->container()->has(ConfigurationInterface::class)) {
        throw new RuntimeException('Configuration contract was not registered in Container.');
    }

    if (!$app->container()->has(ConnectionManager::class)) {
        throw new RuntimeException('Database manager was not registered in Container.');
    }

    if (!$app->container()->has(Router::class)) {
        throw new RuntimeException('Router was not registered in Container.');
    }

    $response = $app->handle(new Request('GET', '/health'));
    if ($response->status() !== 200 || json_decode($response->content(), true) !== ['status' => 'ok']) {
        throw new RuntimeException('Application HTTP lifecycle failed.');
    }

    // boot() and route loading must be idempotent.
    $routeCount = count($app->router()->all());
    $app->boot();
    if (count($app->router()->all()) !== $routeCount) {
        throw new RuntimeException('Routes were loaded more than once.');
    }

    echo "Application subsystem tests passed.\n";
} finally {
    if (isset($loader) && $loader instanceof ClassLoader) {
        $loader->unregister();
    }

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
