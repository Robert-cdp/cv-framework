<?php

declare(strict_types=1);

namespace CV\System\Loading\Resolution;

final class PathNormalizer
{
    public function normalize(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    public function join(string ...$segments): string
    {
        $path = implode('/', array_map(
            fn (string $segment): string => trim($this->normalize($segment), '/'),
            $segments
        ));

        if (isset($segments[0]) && preg_match('/^[A-Za-z]:[\\\\\/]/', $segments[0])) {
            $path = $this->normalize($segments[0]) . '/' . implode('/', array_map(
                fn (string $segment): string => trim($this->normalize($segment), '/'),
                array_slice($segments, 1)
            ));
        } elseif (isset($segments[0]) && str_starts_with($this->normalize($segments[0]), '/')) {
            $path = '/' . $path;
        }

        return preg_replace('#/+#', '/', $path) ?? $path;
    }
}
