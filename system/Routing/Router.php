<?php

declare(strict_types=1);

namespace CV\System\Routing;

use CV\System\Container\Container;
use CV\System\Http\Request;
use CV\System\Http\Response;

use RuntimeException;
use InvalidArgumentException;

final class Router
{
    private array $routes = [];
    private array $groups = [];

    public function __construct(private Container $container)
    {
    }

    public function get(string $uri, mixed $action): RouteDefinition
    {
        return $this->add('GET', $uri, $action);
    }
    public function post(string $uri, mixed $action): RouteDefinition
    {
        return $this->add('POST', $uri, $action);
    }
    public function put(string $uri, mixed $action): RouteDefinition
    {
        return $this->add('PUT', $uri, $action);
    }
    public function patch(string $uri, mixed $action): RouteDefinition
    {
        return $this->add('PATCH', $uri, $action);
    }
    public function delete(string $uri, mixed $action): RouteDefinition
    {
        return $this->add('DELETE', $uri, $action);
    }
    public function options(string $uri, mixed $action): RouteDefinition
    {
        return $this->add('OPTIONS', $uri, $action);
    }
    public function match(array $methods, string $uri, mixed $action): RouteDefinition
    {
        return $this->add($methods, $uri, $action);
    }
    public function any(string $uri, mixed $action): RouteDefinition
    {
        return $this->match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
    }

    public function add(string|array $methods, string $uri, mixed $action): RouteDefinition
    {
        $methods = array_values(array_unique(array_map('strtoupper', (array)$methods)));
        $group = $this->currentGroup();
        $prefix = trim($group['prefix'] ?? '', '/');
        $path = trim($uri, '/');
        $fullPath = '/' . trim($prefix . '/' . $path, '/');
        if ($fullPath !== '/') $fullPath = rtrim($fullPath, '/');

        $definition = new RouteDefinition($methods, $fullPath, $action, $group['as'] ?? '');
        foreach ($this->routes as $registered) {
            if ($registered->uri() === $fullPath && array_intersect($registered->methods(), $methods)) {
                throw new InvalidArgumentException('Ruta duplicada: ' . implode('|', $methods) . ' ' . $fullPath);
            }
        }
        if (!empty($group['middleware'])) $definition->middleware($group['middleware']);
        $this->routes[] = $definition;
        return $definition;
    }

    public function prefix(string $prefix): RouteGroup
    {
        return (new RouteGroup($this))->prefix($prefix);
    }
    public function name(string $name): RouteGroup
    {
        return (new RouteGroup($this))->name($name);
    }
    public function middleware(string|array $middleware): RouteGroup
    {
        return (new RouteGroup($this))->middleware($middleware);
    }

    public function group(array $attributes, callable $callback): void
    {
        $parent = $this->currentGroup();
        $merged = [
            'prefix' => trim(($parent['prefix'] ?? '') . '/' . ($attributes['prefix'] ?? ''), '/'),
            'as' => ($parent['as'] ?? '') . ($attributes['as'] ?? ''),
            'middleware' => array_merge($parent['middleware'] ?? [], $attributes['middleware'] ?? []),
        ];
        $this->groups[] = $merged;
        try {
            $callback();
        } finally {
            array_pop($this->groups);
        }
    }

    private function currentGroup(): array
    {
        return $this->groups ? $this->groups[array_key_last($this->groups)] : [];
    }
    public function all(): array
    {
        return $this->routes;
    }

    public function dispatch(Request $request): mixed
    {
        $path = $this->normalizePath($request->path());
        $allowed = [];
        foreach ($this->routes as $route) {
            $params = $this->matchRoute($route, $path);
            if ($params === null) continue;
            if (!in_array($request->method(), $route->methods(), true)) {
                $allowed = array_merge($allowed, $route->methods());
                continue;
            }
            $destination = fn(Request $req) => $this->invoke($route->action(), $req, $params);
            foreach (array_reverse($route->middlewares()) as $middleware) {
                $next = $destination;
                $destination = function (Request $req) use ($middleware, $next) {
                    $instance = is_object($middleware) ? $middleware : $this->container->get($middleware);
                    if (method_exists($instance, 'handle')) return $instance->handle($req, $next);
                    if (is_callable($instance)) return $instance($req, $next);
                    throw new RuntimeException('Middleware inválido: ' . (is_string($middleware) ? $middleware : get_debug_type($middleware)));
                };
            }
            return $destination($request);
        }
        if ($allowed) return new Response('405 - Método no permitido', 405, ['Content-Type' => 'text/html; charset=UTF-8', 'Allow' => implode(', ', array_unique($allowed))]);
        return Response::html('404 - Página no encontrada', 404);
    }

    private function invoke(mixed $action, Request $request, array $params): mixed
    {
        if (is_array($action) && count($action) === 2) {
            [$target, $method] = $action;
            $controller = is_object($target) ? $target : $this->container->get($target);
            if (!is_callable([$controller, $method])) throw new RuntimeException('Acción de ruta no válida.');
            return $controller->{$method}($request, ...array_values($params));
        }
        if (is_string($action) && str_contains($action, '@')) {
            [$class, $method] = explode('@', $action, 2);
            return $this->invoke([$class, $method], $request, $params);
        }
        if (is_callable($action)) return $action($request, ...array_values($params));
        throw new RuntimeException('Acción de ruta no válida.');
    }

    private function matchRoute(RouteDefinition $route, string $path): ?array
    {
        $names = [];
        $parts = preg_split('/(\{[A-Za-z_][A-Za-z0-9_]*\})/', $route->uri(), -1, PREG_SPLIT_DELIM_CAPTURE);
        $pattern = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $part, $m)) {
                $name = $m[1];
                $names[] = $name;
                $expression = $route->wheres()[$name] ?? '[^/]+';
                $pattern .= '(?P<' . $name . '>' . $expression . ')';
            } else {
                $pattern .= preg_quote($part, '#');
            }
        }
        if (!preg_match('#^' . $pattern . '/?$#uD', $path, $matches, PREG_UNMATCHED_AS_NULL)) return null;
        $params = [];
        foreach ($names as $name) $params[$name] = rawurldecode((string)($matches[$name] ?? ''));
        return $params;
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim(parse_url($path, PHP_URL_PATH) ?: '/', '/');
        return $path === '//' ? '/' : $path;
    }

    public function url(string $name, array $parameters = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->routeName() !== $name) continue;
            $uri = preg_replace_callback('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', function ($m) use (&$parameters, $name) {
                if (!array_key_exists($m[1], $parameters)) throw new RuntimeException("Falta el parámetro '{$m[1]}' para la ruta '{$name}'.");
                $value = rawurlencode((string)$parameters[$m[1]]);
                unset($parameters[$m[1]]);
                return $value;
            }, $route->uri());
            if ($parameters) $uri .= '?' . http_build_query($parameters);
            return $uri;
        }
        throw new RuntimeException("Ruta nombrada no encontrada: {$name}");
    }
}
