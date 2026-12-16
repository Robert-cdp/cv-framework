<?php

declare(strict_types=1);

namespace CV\System\Routing;

final class RouteGroup
{
    public function __construct(private Router $router, private array $attributes = []) {}

    public function get(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add('GET', $uri, $action);
    }
    public function post(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add('POST', $uri, $action);
    }
    public function put(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add('PUT', $uri, $action);
    }
    public function patch(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add('PATCH', $uri, $action);
    }
    public function delete(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add('DELETE', $uri, $action);
    }
    public function options(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add('OPTIONS', $uri, $action);
    }
    public function match(array $methods, string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add($methods, $uri, $action);
    }
    public function any(string $uri, mixed $action): RouteDefinition
    {
        return $this->router->add(['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
    }
    public function prefix(string $prefix): self
    {
        return new self($this->router, array_merge($this->attributes, ['prefix' => $prefix]));
    }
    public function name(string $name): self
    {
        return new self($this->router, array_merge($this->attributes, ['as' => $name]));
    }
    public function middleware(string|array $middleware): self
    {
        return new self($this->router, array_merge($this->attributes, ['middleware' => array_merge($this->attributes['middleware'] ?? [], (array)$middleware)]));
    }
    public function group(callable $callback): void
    {
        $this->router->group($this->attributes, $callback);
    }
}
