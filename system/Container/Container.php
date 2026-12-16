<?php

declare(strict_types=1);

namespace CV\System\Container;

use CV\System\Container\Contracts\ContainerInterface;
use CV\System\Container\Definitions\Binding;
use CV\System\Container\Exceptions\BindingNotFoundException;
use CV\System\Container\Exceptions\BindingResolutionException;
use CV\System\Container\Exceptions\CircularDependencyException;
use CV\System\Container\Resolution\ConcreteResolver;
use CV\System\Container\Resolution\ParameterResolver;
use Closure;
use ReflectionFunction;
use ReflectionMethod;
use Throwable;

final class Container implements ContainerInterface
{
    /** @var array<string, Binding> */
    private array $bindings = [];
    /** @var array<string, object> */
    private array $instances = [];
    /** @var array<string, object> */
    private array $scopedInstances = [];
    /** @var array<string, string> */
    private array $aliases = [];
    /** @var list<string> */
    private array $buildStack = [];
    private ConcreteResolver $resolver;

    public function __construct()
    {
        $this->resolver = new ConcreteResolver($this);
    }

    public function bind(string $abstract, mixed $concrete = null): void
    {
        $this->register($abstract, $concrete ?? $abstract, Binding::TRANSIENT);
    }

    public function singleton(string $abstract, mixed $concrete = null): void
    {
        $this->register($abstract, $concrete ?? $abstract, Binding::SINGLETON);
    }

    public function scoped(string $abstract, mixed $concrete = null): void
    {
        $this->register($abstract, $concrete ?? $abstract, Binding::SCOPED);
    }

    private function register(string $abstract, mixed $concrete, string $lifetime): void
    {
        $abstract = $this->normalize($abstract);
        if ($abstract === '') {
            throw new BindingResolutionException('Binding identifier cannot be empty.');
        }
        $this->bindings[$abstract] = new Binding($concrete, $lifetime);
        unset($this->instances[$abstract], $this->scopedInstances[$abstract]);
    }

    public function instance(string $abstract, object $instance): void
    {
        $abstract = $this->normalize($abstract);
        $this->instances[$abstract] = $instance;
        unset($this->bindings[$abstract], $this->scopedInstances[$abstract]);
    }

    public function alias(string $abstract, string $alias): void
    {
        $abstract = $this->normalize($abstract);
        $alias = $this->normalize($alias);
        if ($abstract === '' || $alias === '' || $abstract === $alias) {
            throw new BindingResolutionException('Invalid container alias.');
        }
        if (isset($this->aliases[$abstract])) {
            throw new BindingResolutionException('An alias cannot be used as the target of another alias.');
        }
        $this->aliases[$alias] = $abstract;
        $this->resolveAlias($alias);
    }

    public function bound(string $abstract): bool
    {
        $abstract = $this->normalize($abstract);
        return isset($this->bindings[$abstract])
            || isset($this->instances[$abstract])
            || isset($this->scopedInstances[$abstract]);
    }

    public function has(string $id): bool
    {
        $id = $this->normalize($id);
        return $this->bound($id) || class_exists($id);
    }

    public function make(string $abstract, array $parameters = []): mixed
    {
        $abstract = $this->resolveAlias($this->normalize($abstract));

        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }
        if (isset($this->scopedInstances[$abstract])) {
            return $this->scopedInstances[$abstract];
        }

        if (in_array($abstract, $this->buildStack, true)) {
            $chain = [...$this->buildStack, $abstract];
            throw new CircularDependencyException(
                'Circular dependency detected: ' . implode(' -> ', $chain)
            );
        }

        $binding = $this->bindings[$abstract] ?? new Binding($abstract);
        $this->buildStack[] = $abstract;

        try {
            $object = $this->resolver->resolve($binding->concrete, $parameters);
            if ($binding->lifetime === Binding::SINGLETON) {
                if (!is_object($object)) {
                    throw new BindingResolutionException('Singleton factory must return an object: ' . $abstract);
                }
                $this->instances[$abstract] = $object;
            } elseif ($binding->lifetime === Binding::SCOPED) {
                if (!is_object($object)) {
                    throw new BindingResolutionException('Scoped factory must return an object: ' . $abstract);
                }
                $this->scopedInstances[$abstract] = $object;
            }
            return $object;
        } catch (Throwable $exception) {
            if ($exception instanceof BindingResolutionException || $exception instanceof CircularDependencyException) {
                throw $exception;
            }
            throw new BindingResolutionException(
                'Failed resolving [' . $abstract . ']: ' . $exception->getMessage(),
                previous: $exception
            );
        } finally {
            array_pop($this->buildStack);
        }
    }

    public function get(string $id): mixed
    {
        try {
            return $this->make($id);
        } catch (BindingResolutionException $exception) {
            if (!$this->bound($id) && !class_exists($id)) {
                throw new BindingNotFoundException('No entry found for [' . $id . '].', previous: $exception);
            }
            throw $exception;
        }
    }

    public function call(callable|array|string $callback, array $parameters = []): mixed
    {
        try {
            if (is_array($callback) && is_string($callback[0] ?? null)) {
                $callback[0] = $this->make($callback[0]);
            } elseif (is_string($callback) && str_contains($callback, '@')) {
                [$class, $method] = explode('@', $callback, 2);
                $callback = [$this->make($class), $method];
            }

            if (!is_callable($callback)) {
                throw new BindingResolutionException('The supplied callback is not callable.');
            }

            if (is_array($callback)) {
                $reflection = new ReflectionMethod($callback[0], $callback[1]);
            } elseif (is_string($callback) && function_exists($callback)) {
                $reflection = new ReflectionFunction($callback);
            } else {
                $reflection = new ReflectionFunction(Closure::fromCallable($callback));
            }

            $arguments = (new ParameterResolver($this))->resolve($reflection, $parameters);
            return $callback(...$arguments);
        } catch (Throwable $exception) {
            if ($exception instanceof BindingResolutionException || $exception instanceof CircularDependencyException) {
                throw $exception;
            }
            throw new BindingResolutionException('Unable to invoke callback: ' . $exception->getMessage(), previous: $exception);
        }
    }

    public function forget(string $abstract): void
    {
        $abstract = $this->resolveAlias($this->normalize($abstract));
        unset($this->bindings[$abstract], $this->instances[$abstract], $this->scopedInstances[$abstract]);
    }

    public function forgetInstance(string $abstract): void
    {
        $abstract = $this->resolveAlias($this->normalize($abstract));
        unset($this->instances[$abstract], $this->scopedInstances[$abstract]);
    }

    public function flushScoped(): void
    {
        $this->scopedInstances = [];
    }

    public function flush(): void
    {
        $this->bindings = [];
        $this->instances = [];
        $this->scopedInstances = [];
        $this->aliases = [];
        $this->buildStack = [];
    }

    /** @return array<string, string> */
    public function getAliases(): array
    {
        return $this->aliases;
    }

    /** @return array<string, Binding> */
    public function getBindings(): array
    {
        return $this->bindings;
    }

    private function resolveAlias(string $abstract): string
    {
        $visited = [];
        while (isset($this->aliases[$abstract])) {
            if (isset($visited[$abstract])) {
                throw new BindingResolutionException('Circular alias detected for [' . $abstract . '].');
            }
            $visited[$abstract] = true;
            $abstract = $this->aliases[$abstract];
        }
        return $abstract;
    }

    private function normalize(string $abstract): string
    {
        return ltrim(trim($abstract), '\\');
    }
}
