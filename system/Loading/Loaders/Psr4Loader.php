<?php

declare(strict_types=1);

namespace CV\System\Loading\Loaders;

use CV\System\Loading\Contracts\ResolverInterface;
use CV\System\Loading\Mapping\NamespaceMap;
use CV\System\Loading\Resolution\FileResolver;
use CV\System\Loading\Resolution\PathNormalizer;

final class Psr4Loader implements ResolverInterface
{
    public function __construct(
        private readonly NamespaceMap $map,
        private readonly FileResolver $files = new FileResolver(),
        private readonly PathNormalizer $paths = new PathNormalizer()
    ) {
    }

    public function resolve(string $class): ?string
    {
        foreach ($this->map->all() as $prefix => $directories) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            if ($relative === '') {
                continue;
            }

            $relativePath = str_replace('\\', '/', $relative) . '.php';
            foreach ($directories as $directory) {
                $file = $this->files->existingFile($this->paths->join($directory, $relativePath));
                if ($file !== null) {
                    return $file;
                }
            }
        }

        return null;
    }
}
