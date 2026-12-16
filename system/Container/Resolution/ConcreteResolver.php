<?php

declare(strict_types=1);

namespace CV\System\Container\Resolution;

use CV\System\Container\Exceptions\BindingResolutionException;
use ReflectionClass;
use Closure;

final class ConcreteResolver
{
    public function __construct(private readonly object $container)
    {
    }

    public function resolve(mixed $concrete, array $parameters = []): mixed
    {
        if ($concrete instanceof Closure) {
            return $concrete($this->container, $parameters);
        }

        if (is_callable($concrete) && !is_string($concrete)) {
            return $concrete($this->container, $parameters);
        }

        if (!is_string($concrete) || !class_exists($concrete)) {
            throw new BindingResolutionException(
                'Concrete implementation is not a resolvable class or factory.'
            );
        }

        try {
            $reflection = new ReflectionClass($concrete);
        } catch (\ReflectionException $exception) {
            throw new BindingResolutionException(
                'Unable to reflect class: ' . $concrete,
                previous: $exception
            );
        }

        if (!$reflection->isInstantiable()) {
            throw new BindingResolutionException('Class is not instantiable: ' . $concrete);
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $resolver = new ParameterResolver($this->container);
        return $reflection->newInstanceArgs($resolver->resolve($constructor, $parameters));
    }
}
