<?php

declare(strict_types=1);

use CV\System\Core\Application;
use CV\System\Loading\ClassLoader;

define('CV_BASE_PATH', dirname(__DIR__));

/*
|--------------------------------------------------------------------------
| Class Loader
|--------------------------------------------------------------------------
*/

require_once CV_BASE_PATH . '/system/Loading/bootstrap.php';

$loader = new ClassLoader(
    CV_BASE_PATH,
    debug: false
);

$loader->register();

/*
|--------------------------------------------------------------------------
| Application
|--------------------------------------------------------------------------
*/

$app = Application::create(
    CV_BASE_PATH,
    [
        'env_file' => '.env',
        'config_path' => 'config',
    ],
    $loader
);

/*
|--------------------------------------------------------------------------
| Session Configuration
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', '28800');

    session_name(
        config('session.cookie', 'cv_store')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => config('session.path', '/'),
        'domain' => config('session.domain', ''),
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Security Headers
|--------------------------------------------------------------------------
*/

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    header(
        'Permissions-Policy: camera=(), microphone=(), geolocation=()'
    );

    if (
        !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off'
    ) {
        header(
            'Strict-Transport-Security: max-age=31536000; includeSubDomains'
        );
    }
}

/*
|--------------------------------------------------------------------------
| CSRF Token
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

return $app;
