<?php

declare(strict_types=1);

use CV\System\View\View;

if (!function_exists('e')) {
    function e(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return \CV\System\Configuration\Config::get($key, $default);
    }
}
if (!function_exists('env')) {
    function env(string $k, mixed $d = null): mixed
    {
        return \CV\System\Environment\Env::get($k, $d);
    }
}
if (!function_exists('view')) {
    function view(string $n, array $d = []): string
    {
        static $v;
        if (!$v)
            $v = new View(CV_BASE_PATH . '/resources/views', CV_BASE_PATH . '/var/cache/views');
        return $v->render($n, $d);
    }
}
if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) env('APP_URL', ''), '/');
        return $base . '/' . ltrim($path, '/');
    }
}
if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e($_SESSION['_csrf'] ?? '') . '">';
    }
}
