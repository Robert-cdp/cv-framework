<?php

declare(strict_types=1);

namespace CV\System\Loading\Loaders;

use CV\System\Loading\Contracts\ResolverInterface;
use CV\System\Loading\Mapping\ClassMap;
use CV\System\Loading\Resolution\FileResolver;

final class ClassMapLoader implements ResolverInterface
{
    public function __construct(
        private readonly ClassMap $map,
        private readonly FileResolver $files = new FileResolver()
    ) {
    }

    public function resolve(string $class): ?string
    {
        $file = $this->map->get($class);
        return $file !== null ? $this->files->existingFile($file) : null;
    }
}
