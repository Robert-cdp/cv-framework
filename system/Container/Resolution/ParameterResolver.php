<?php

declare(strict_types=1);

namespace CV\System\Container\Resolution;

use CV\System\Container\Exceptions\BindingResolutionException;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;
use ReflectionIntersectionType;
use ReflectionClass;
use Closure;

final class ParameterResolver
{
    public function __construct(private readonly object $container)
    {
    }

    public function resolve(ReflectionFunction|ReflectionMethod $reflector, array $parameters = []): array
    {
        $resolved = [];
        foreach ($reflector->getParameters() as $parameter) {
            $name = $parameter->getName();
            if (array_key_exists($name, $parameters)) {
                $resolved[] = $parameters[$name];
                continue;
            }

            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $resolved[] = $this->container->make($type->getName());
                continue;
            }

            if ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
                $classType = $this->selectResolvableClassType($type->getTypes());
                if ($classType !== null) {
                    $resolved[] = $this->container->make($classType->getName());
                    continue;
                }
            }

            if ($parameter->isDefaultValueAvailable()) {
                $resolved[] = $parameter->getDefaultValue();
                continue;
            }

            if ($parameter->allowsNull()) {
                $resolved[] = null;
                continue;
            }

            throw new BindingResolutionException(sprintf(
                'Unable to resolve parameter $%s%s.',
                $name,
                $type ? ' of type ' . (string) $type : ''
            ));
        }
        return $resolved;
    }

    private function selectResolvableClassType(array $types): ?ReflectionNamedType
    {
        foreach ($types as $type) {
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                return $type;
            }
        }
        return null;
    }
}
