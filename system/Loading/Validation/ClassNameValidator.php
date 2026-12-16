<?php

declare(strict_types=1);

namespace CV\System\Loading\Validation;

final class ClassNameValidator
{
    public function isValid(string $class): bool
    {
        $class = ltrim($class, '\\');
        return $class !== '' && preg_match(
            '/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/',
            $class
        ) === 1;
    }
}
