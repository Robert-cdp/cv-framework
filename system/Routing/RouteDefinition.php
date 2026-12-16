<?php

declare(strict_types=1);

namespace CV\System\Routing;

final class RouteDefinition
{
    private ?string $name = null;
    private array $middleware = [];
    private array $wheres = [];

    public function __construct(
        private array $methods,
        private string $uri,
        private mixed $action,
        private string $namePrefix = ''
    ) {}

    public function name(string $name): self
    {
        $this->name = $this->namePrefix . $name;
        return $this;
    }
    public function middleware(string|array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);
        return $this;
    }
    public function where(string|array $name, ?string $expression = null): self
    {
        $this->wheres = array_merge($this->wheres, is_array($name) ? $name : [$name => $expression]);
        return $this;
    }
    public function methods(): array
    {
        return $this->methods;
    }
    public function uri(): string
    {
        return $this->uri;
    }
    public function action(): mixed
    {
        return $this->action;
    }
    public function routeName(): ?string
    {
        return $this->name;
    }
    public function middlewares(): array
    {
        return $this->middleware;
    }
    public function wheres(): array
    {
        return $this->wheres;
    }
}
