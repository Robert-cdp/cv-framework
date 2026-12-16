<?php

declare(strict_types=1);

namespace CV\System\Loading\Mapping;

final class MappingRegistry
{
    public function __construct(
        private readonly NamespaceMap $namespaces = new NamespaceMap(),
        private readonly ClassMap $classes = new ClassMap()
    ) {
    }

    public function namespaces(): NamespaceMap
    {
        return $this->namespaces;
    }

    public function classes(): ClassMap
    {
        return $this->classes;
    }
}
