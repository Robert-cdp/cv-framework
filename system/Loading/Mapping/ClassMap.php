<?php

declare(strict_types=1);

namespace CV\System\Loading\Mapping;

use CV\System\Loading\Exceptions\InvalidClassMapException;

final class ClassMap
{
    /** @var array<string, string> */
    private array $classes = [];

    /** @param array<string, string> $classes */
    public function add(array $classes, bool $overwrite = false): void
    {
        foreach ($classes as $class => $file) {
            $class = ltrim((string) $class, '\\');
            if (!$this->isValidClassName($class) || !is_string($file) || trim($file) === '') {
                throw new InvalidClassMapException('Class map entries require a valid fully-qualified class name and file path.');
            }

            $file = str_replace('\\', '/', trim($file));
            foreach ($this->classes as $existingClass => $existingFile) {
                if (strcasecmp($existingClass, $class) === 0 && $existingClass !== $class && $existingFile !== $file && !$overwrite) {
                    throw new InvalidClassMapException(sprintf(
                        'Case-insensitive class map conflict between "%s" and "%s".',
                        $existingClass,
                        $class
                    ));
                }
            }
            if (isset($this->classes[$class]) && $this->classes[$class] !== $file && !$overwrite) {
                throw new InvalidClassMapException(sprintf(
                    'Class map conflict for "%s": it is already mapped to "%s".',
                    $class,
                    $this->classes[$class]
                ));
            }
            $this->classes[$class] = $file;
        }
    }

    public function remove(string $class): bool
    {
        $class = ltrim($class, '\\');
        if (!isset($this->classes[$class])) {
            return false;
        }
        unset($this->classes[$class]);
        return true;
    }

    public function get(string $class): ?string
    {
        return $this->classes[ltrim($class, '\\')] ?? null;
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->classes;
    }

    private function isValidClassName(string $class): bool
    {
        return $class !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $class) === 1;
    }
}
