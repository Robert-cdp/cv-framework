<?php

declare(strict_types=1);

namespace CV\System\Loading\Resolution;

use CV\System\Loading\Cache\ResolvedClassCache;
use CV\System\Loading\Contracts\ResolverInterface;
use CV\System\Loading\Diagnostics\LoaderStatistics;
use CV\System\Loading\Validation\ClassNameValidator;

final class ClassResolver
{
    /** @param list<ResolverInterface> $resolvers */
    public function __construct(
        private array $resolvers,
        private readonly ResolvedClassCache $cache = new ResolvedClassCache(),
        private readonly LoaderStatistics $statistics = new LoaderStatistics(),
        private readonly ClassNameValidator $validator = new ClassNameValidator()
    ) {
    }

    public function resolve(string $class): ?string
    {
        $startedAt = hrtime(true);
        $class = ltrim($class, '\\');
        $this->statistics->increment('requests');

        if (!$this->validator->isValid($class)) {
            $this->statistics->increment('not_found');
            $this->statistics->addTime(hrtime(true) - $startedAt);
            return null;
        }

        if ($this->cache->has($class)) {
            $this->statistics->increment('cache_hits');
            $file = $this->cache->get($class);
            $this->statistics->increment($file === null ? 'not_found' : 'resolved');
            $this->statistics->addTime(hrtime(true) - $startedAt);
            return $file;
        }

        $this->statistics->increment('cache_misses');
        foreach ($this->resolvers as $resolver) {
            $this->statistics->increment('resolver_attempts');
            $file = $resolver->resolve($class);
            if ($file !== null) {
                $this->cache->set($class, $file);
                $this->statistics->increment('resolved');
                $this->statistics->addTime(hrtime(true) - $startedAt);
                return $file;
            }
        }

        $this->cache->set($class, null);
        $this->statistics->increment('not_found');
        $this->statistics->addTime(hrtime(true) - $startedAt);
        return null;
    }

    public function clearCache(): void
    {
        $this->cache->clear();
    }

    public function cache(): ResolvedClassCache
    {
        return $this->cache;
    }
}
