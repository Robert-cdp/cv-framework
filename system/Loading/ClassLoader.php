<?php

declare(strict_types=1);

namespace CV\System\Loading;

use CV\System\Loading\Cache\ResolvedClassCache;
use CV\System\Loading\Diagnostics\LoaderDiagnostics;
use CV\System\Loading\Diagnostics\LoaderStatistics;
use CV\System\Loading\Validation\ClassDeclarationInspector;
use CV\System\Loading\Exceptions\LoadingException;
use CV\System\Loading\Loaders\ClassMapLoader;
use CV\System\Loading\Loaders\Psr4Loader;
use CV\System\Loading\Mapping\MappingRegistry;
use CV\System\Loading\Resolution\ClassResolver;
use CV\System\Loading\Resolution\FileResolver;
use CV\System\Loading\Resolution\PathNormalizer;

/** Main SPL adapter and public API for the CV Framework loading subsystem. */
final class ClassLoader
{
    private readonly MappingRegistry $mappings;
    private readonly ResolvedClassCache $cache;
    private readonly ClassResolver $resolver;
    private readonly LoaderDiagnostics $diagnostics;
    private readonly LoaderStatistics $statistics;
    private readonly ClassDeclarationInspector $inspector;
    private bool $registered = false;

    public function __construct(
        private readonly string $basePath,
        bool $debug = false
    ) {
        $paths = new PathNormalizer();
        $files = new FileResolver($paths);
        $this->mappings = new MappingRegistry();
        $this->cache = new ResolvedClassCache();
        $this->diagnostics = new LoaderDiagnostics($debug);
        $this->statistics = new LoaderStatistics();
        $this->inspector = new ClassDeclarationInspector();

        $root = rtrim($paths->normalize($basePath), '/');
        $this->mappings->namespaces()->add('CV\\System\\', $root . '/system');
        $this->mappings->namespaces()->add('App\\', $root . '/app');

        $this->resolver = new ClassResolver([
            new ClassMapLoader($this->mappings->classes(), $files),
            new Psr4Loader($this->mappings->namespaces(), $files, $paths),
        ], $this->cache, $this->statistics);
    }

    public function register(bool $prepend = false): void
    {
        if ($this->registered) {
            return;
        }
        spl_autoload_register([$this, 'load'], true, $prepend);
        $this->registered = true;
    }

    public function unregister(): void
    {
        if (!$this->registered) {
            return;
        }
        spl_autoload_unregister([$this, 'load']);
        $this->registered = false;
    }

    /** @param string|list<string> $directories */
    public function addPsr4(string $prefix, string|array $directories, bool $prepend = false): self
    {
        $this->mappings->namespaces()->add($prefix, $directories, $prepend);
        $this->cache->clear();
        return $this;
    }

    /** @param array<string, string> $classMap */
    public function addClassMap(array $classMap, bool $overwrite = false): self
    {
        $this->mappings->classes()->add($classMap, $overwrite);
        $this->cache->clear();
        return $this;
    }

    /** Load a previously generated PHP class map. */
    public function addClassMapFromFile(string $file): self
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new LoadingException('The class map file does not exist or is not readable: ' . $file);
        }

        $classMap = require $file;
        if (!is_array($classMap)) {
            throw new LoadingException('The class map file must return an array.');
        }

        return $this->addClassMap($classMap);
    }

    public function removePsr4(string $prefix): bool
    {
        $removed = $this->mappings->namespaces()->remove($prefix);
        if ($removed) {
            $this->cache->clear();
        }
        return $removed;
    }

    public function removeClassMap(string $class): bool
    {
        $removed = $this->mappings->classes()->remove($class);
        if ($removed) {
            $this->cache->clear();
        }
        return $removed;
    }

    public function load(string $class): bool
    {
        $file = $this->findFile($class);
        if ($file === null) {
            return false;
        }

        try {
            require_once $file;
            $this->statistics->increment('loaded');
            return true;
        } catch (\Throwable $exception) {
            $this->statistics->increment('load_failures');
            throw $exception;
        }
    }

    public function findFile(string $class): ?string
    {
        $class = ltrim($class, '\\');
        $file = $this->resolver->resolve($class);
        $this->diagnostics->record($class, $file);
        return $file;
    }

    public function canLoad(string $class): bool
    {
        return $this->findFile($class) !== null;
    }

    /** @return array<string, list<string>> */
    public function getPrefixes(): array
    {
        return $this->mappings->namespaces()->all();
    }

    /** @return array<string, string> */
    public function getClassMap(): array
    {
        return $this->mappings->classes()->all();
    }

    public function clearCache(): void
    {
        $this->resolver->clearCache();
    }

    public function isRegistered(): bool
    {
        return $this->registered;
    }

    public function cache(): ResolvedClassCache
    {
        return $this->cache;
    }

    public function diagnostics(): LoaderDiagnostics
    {
        return $this->diagnostics;
    }

    public function statistics(): LoaderStatistics
    {
        return $this->statistics;
    }

    public function resetStatistics(): void
    {
        $this->statistics->reset();
    }

    /** @return array<string, mixed> */
    public function performanceReport(): array
    {
        return $this->statistics->snapshot() + [
            'resolved_cache_entries' => $this->cache->count(),
            'registered' => $this->registered,
        ];
    }

    /** @return list<\CV\System\Loading\Diagnostics\NamespaceConflict> */
    public function namespaceConflicts(): array
    {
        return $this->mappings->namespaces()->conflicts();
    }

    /** Check that every class-map entry points to a file declaring that class-like symbol. */
    public function validateClassMap(): array
    {
        $issues = [];
        foreach ($this->mappings->classes()->all() as $class => $file) {
            if (!is_file($file)) {
                $issues[] = ['class' => $class, 'file' => $file, 'issue' => 'file_not_found'];
                continue;
            }
            if (!$this->inspector->declares($file, $class)) {
                $issues[] = ['class' => $class, 'file' => $file, 'issue' => 'declaration_mismatch'];
            }
        }
        return $issues;
    }
}
