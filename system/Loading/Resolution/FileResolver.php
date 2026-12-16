<?php

declare(strict_types=1);

namespace CV\System\Loading\Resolution;

final class FileResolver
{
    public function __construct(private readonly PathNormalizer $paths = new PathNormalizer())
    {
    }

    public function existingFile(string $path): ?string
    {
        $path = $this->paths->normalize($path);
        if (!is_file($path)) {
            return null;
        }

        $realPath = realpath($path);
        return $this->paths->normalize($realPath !== false ? $realPath : $path);
    }
}
