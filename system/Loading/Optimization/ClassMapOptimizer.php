<?php

declare(strict_types=1);

namespace CV\System\Loading\Optimization;

use CV\System\Loading\Cache\FileCache;

final class ClassMapOptimizer
{
    public function __construct(
        private readonly ClassMapGenerator $generator,
        private readonly FileCache $cache
    ) {
    }

    /** @param list<string> $directories */
    public function optimize(array $directories, string $cacheName = 'classmap'): string
    {
        $map = $this->generator->generate($directories);
        return $this->cache->write($cacheName, $map);
    }
}
