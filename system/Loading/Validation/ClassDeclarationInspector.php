<?php

declare(strict_types=1);

namespace CV\System\Loading\Validation;

use ParseError;
use RuntimeException;

/** Inspects PHP tokens without executing the inspected source file. */
final class ClassDeclarationInspector
{
    public function declares(string $file, string $expectedClass): bool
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
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token)) {
                continue;
            }

            if ($token[0] === T_NAMESPACE) {
                [$namespace, $end] = $this->readNamespace($tokens, $i + 1);
                $i = $end;
                continue;
            }

            if (!in_array($token[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                continue;
            }

            $previous = $this->previousSignificant($tokens, $i - 1);
            if (is_array($previous) && in_array($previous[0], [T_NEW, T_DOUBLE_COLON], true)) {
                continue;
            }

            $next = $this->nextSignificant($tokens, $i + 1);
            if (!is_array($next) || $next[0] !== T_STRING) {
                continue;
            }

            $declared = ($namespace !== '' ? $namespace . '\\' : '') . $next[1];
            if (strcasecmp(ltrim($declared, '\\'), ltrim($expectedClass, '\\')) === 0) {
                return true;
            }
        }

        return false;
    }

    private function readNamespace(array $tokens, int $index): array
    {
        $name = '';
        $count = count($tokens);
        for ($i = $index; $i < $count; $i++) {
            $token = $tokens[$i];
            if ($token === ';' || $token === '{') {
                return [trim($name, '\\'), $i];
            }
            if (is_array($token) && in_array($token[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                $name .= $token[1];
            } elseif ($token === '\\') {
                $name .= '\\';
            }
        }
        return [trim($name, '\\'), $count - 1];
    }

    private function previousSignificant(array $tokens, int $index): mixed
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

    private function nextSignificant(array $tokens, int $index): mixed
    {
        for ($count = count($tokens); $index < $count; $index++) {
            $token = $tokens[$index];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $token;
        }
        return null;
    }
}
