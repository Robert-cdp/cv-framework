<?php

declare(strict_types=1);

namespace CV\System\Loading\Mapping;

use CV\System\Loading\Diagnostics\NamespaceConflict;
use CV\System\Loading\Exceptions\InvalidNamespaceException;

final class NamespaceMap
{
    /** @var array<string, list<string>> */
    private array $mappings = [];

    /** @param string|list<string> $directories */
    public function add(string $prefix, string|array $directories, bool $prepend = false): void
    {
        if ($prefix === '' || !preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\)+$/', $prefix)) {
            throw new InvalidNamespaceException('Invalid PSR-4 namespace prefix: ' . $prefix);
        }

        $normalized = [];
        foreach ((array) $directories as $directory) {
            if (!is_string($directory) || trim($directory) === '') {
                throw new InvalidNamespaceException('Namespace directories must be non-empty strings.');
            }
            $directory = rtrim(str_replace('\\', '/', trim($directory)), '/');
            if ($directory === '') {
                throw new InvalidNamespaceException('Namespace directories must resolve to a directory path.');
            }
            $normalized[] = $directory;
        }
        if ($normalized === []) {
            throw new InvalidNamespaceException('At least one namespace directory must be provided.');
        }

        $current = $this->mappings[$prefix] ?? [];
        $merged = $prepend ? array_merge($normalized, $current) : array_merge($current, $normalized);
        $this->mappings[$prefix] = array_values(array_unique($merged));
        $this->sort();
    }

    public function remove(string $prefix): bool
    {
        if (!isset($this->mappings[$prefix])) {
            return false;
        }
        unset($this->mappings[$prefix]);
        return true;
    }

    /** @return array<string, list<string>> */
    public function all(): array
    {
        return $this->mappings;
    }

    /** @return list<string> */
    public function directoriesFor(string $prefix): array
    {
        return $this->mappings[$prefix] ?? [];
    }

    /** @return list<NamespaceConflict> */
    public function conflicts(): array
    {
        $prefixes = array_keys($this->mappings);
        $conflicts = [];
        $count = count($prefixes);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $prefixes[$i];
                $b = $prefixes[$j];
                if (str_starts_with($a, $b) || str_starts_with($b, $a)) {
                    $conflicts[] = new NamespaceConflict($a, $b);
                }
            }
        }
        return $conflicts;
    }

    private function sort(): void
    {
        uksort($this->mappings, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
    }
}
