<?php

declare(strict_types=1);

namespace CV\System\Container\Contracts;

interface ContainerInterface
{
    public function bind(string $abstract, mixed $concrete = null): void;
    public function singleton(string $abstract, mixed $concrete = null): void;
    public function scoped(string $abstract, mixed $concrete = null): void;
    public function instance(string $abstract, object $instance): void;
    public function alias(string $abstract, string $alias): void;
    public function bound(string $abstract): bool;
    public function has(string $id): bool;
    public function make(string $abstract, array $parameters = []): mixed;
    public function get(string $id): mixed;
    public function call(callable|array|string $callback, array $parameters = []): mixed;
}
