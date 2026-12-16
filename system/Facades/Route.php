<?php

declare(strict_types=1);

namespace CV\System\Facades;

use CV\System\Routing\Router;
use LogicException;

final class Route
{
    private static ?Router $router = null;
    public static function setRouter(Router $router): void
    {
        self::$router = $router;
    }
    private static function router(): Router
    {
        return self::$router ?? throw new LogicException('La fachada Route no ha sido inicializada.');
    }
    public static function get(string $uri, mixed $action)
    {
        return self::router()->get($uri, $action);
    }
    public static function post(string $uri, mixed $action)
    {
        return self::router()->post($uri, $action);
    }
    public static function put(string $uri, mixed $action)
    {
        return self::router()->put($uri, $action);
    }
    public static function patch(string $uri, mixed $action)
    {
        return self::router()->patch($uri, $action);
    }
    public static function delete(string $uri, mixed $action)
    {
        return self::router()->delete($uri, $action);
    }
    public static function options(string $uri, mixed $action)
    {
        return self::router()->options($uri, $action);
    }
    public static function match(array $methods, string $uri, mixed $action)
    {
        return self::router()->match($methods, $uri, $action);
    }
    public static function any(string $uri, mixed $action)
    {
        return self::router()->any($uri, $action);
    }
    public static function prefix(string $prefix)
    {
        return self::router()->prefix($prefix);
    }
    public static function name(string $name)
    {
        return self::router()->name($name);
    }
    public static function middleware(string|array $middleware)
    {
        return self::router()->middleware($middleware);
    }
    public static function group(callable $callback): void
    {
        self::router()->group([], $callback);
    }
    public static function url(string $name, array $parameters = []): string
    {
        return self::router()->url($name, $parameters);
    }
}
