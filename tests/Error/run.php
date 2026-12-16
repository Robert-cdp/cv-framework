<?php

declare(strict_types=1);

use CV\System\Error\ExceptionHandler;
use CV\System\Error\Logging\ErrorLogger;
use CV\System\Error\Rendering\ErrorRenderer;

$root = dirname(__DIR__, 2);
require $root . '/system/Loading/bootstrap.php';
$loader = new CV\System\Loading\ClassLoader($root);
$loader->register();

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$temp = sys_get_temp_dir() . '/cv-error-tests-' . bin2hex(random_bytes(4));
$logger = new ErrorLogger($temp);
$renderer = new ErrorRenderer();
$handler = new ExceptionHandler($logger, $renderer, true, '9.8.7');
$exception = new RuntimeException('Error de prueba <script>alert(1)</script>');
$response = $handler->render($exception);

expect($response instanceof CV\System\Http\Response, 'Handler must return an HTTP response.');
expect($response->status() === 500, 'Error response must use HTTP 500.');
$body = $response->content();
expect(str_contains($body, 'Conexión Virtual Framework PHP'), 'Brand must be visible.');
expect(str_contains($body, 'v9.8.7'), 'Framework version must be visible.');
expect(str_contains($body, '&lt;script&gt;'), 'Exception output must be escaped.');
expect(str_contains($body, 'Stack trace'), 'Debug output must include stack trace.');

$files = glob($temp . '/cv-framework-*.log') ?: [];
expect(count($files) === 1, 'An error log file must be created.');
$record = json_decode(trim((string) file_get_contents($files[0])), true);
expect(is_array($record) && isset($record['reference'], $record['message']), 'Log record must be valid JSON.');

$production = new ExceptionHandler($logger, $renderer, false, '9.8.7');
$productionBody = $production->render(new RuntimeException('SECRET-DETAIL'))->content();
expect(!str_contains($productionBody, 'SECRET-DETAIL'), 'Production output must hide exception details.');
expect(str_contains($productionBody, 'Conexión Virtual Framework PHP'), 'Production page must retain branding.');

foreach ($files as $file) {
    @unlink($file);
}
@rmdir($temp);

echo "Error subsystem tests passed.\n";
