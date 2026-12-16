<?php

declare(strict_types=1);

namespace CV\System\Loading\Optimization;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RecursiveCallbackFilterIterator;
use FilesystemIterator;
use ParseError;
use RuntimeException;

final class ClassMapGenerator
{
    /** @param list<string> $excludedDirectories */
    public function __construct(private readonly array $excludedDirectories = [])
    {
    }

    /** @return array<string, string> Fully-qualified class-like name => absolute file path. */
    public function generate(array $directories): array
    {
        $map = [];
        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveCallbackFilterIterator(
                    new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
                    function ($current): bool {
                        if ($current->isDir() && in_array($current->getFilename(), $this->excludedDirectories, true)) {
                            return false;
                        }
                        return true;
                    }
                )
            );

            foreach ($iterator as $file) {
                if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                    continue;
                }
                $resolvedPath = realpath($file->getPathname()) ?: $file->getPathname();
                foreach ($this->extractNames($file->getPathname()) as $name) {
                    if (isset($map[$name]) && $map[$name] !== $resolvedPath) {
                        throw new RuntimeException(sprintf(
                            'Duplicate class-like declaration "%s" found in "%s" and "%s".',
                            $name,
                            $map[$name],
                            $resolvedPath
                        ));
                    }
                    $map[$name] = $resolvedPath;
                }
            }
        }

        ksort($map);
        return $map;
    }

    /** @return list<string> */
    private function extractNames(string $file): array
    {
        $source = file_get_contents($file);
        if ($source === false) {
            throw new RuntimeException("Unable to read PHP file: {$file}");
        }
        try {
            $tokens = token_get_all($source, TOKEN_PARSE);
        } catch (ParseError $exception) {
            throw new RuntimeException("Unable to parse PHP file {$file}: {$exception->getMessage()}", 0, $exception);
        }

        $namespace = '';
        $names = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token)) {
                continue;
            }

            if ($token[0] === T_NAMESPACE) {
                $namespaceParts = '';
                for ($j = $i + 1; $j < $count; $j++) {
                    $part = $tokens[$j];
                    if ($part === ';' || $part === '{') {
                        $i = $j;
                        break;
                    }
                    if (is_array($part) && in_array($part[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                        $namespaceParts .= $part[1];
                    } elseif ($part === '\\') {
                        $namespaceParts .= '\\';
                    }
                }
                $namespace = trim($namespaceParts, '\\');
                continue;
            }

            if (!in_array($token[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                continue;
            }

            $previous = $this->previousSignificantToken($tokens, $i - 1);
            if (is_array($previous) && in_array($previous[0], [T_NEW, T_DOUBLE_COLON], true)) {
                continue;
            }

            $next = $this->nextSignificantToken($tokens, $i + 1);
            if (is_array($next) && $next[0] === T_STRING) {
                $names[] = ($namespace !== '' ? $namespace . '\\' : '') . $next[1];
            }
        }

        return $names;
    }

    private function previousSignificantToken(array $tokens, int $index): mixed
    {
        for (; $index >= 0; $index--) {
            $token = $tokens[$index];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $token;
        }
        return null;
    }

    private function nextSignificantToken(array $tokens, int $index): mixed
    {
        $count = count($tokens);
        for (; $index < $count; $index++) {
            $token = $tokens[$index];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $token;
        }
        return null;
    }
}
