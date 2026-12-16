<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class CsrfCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@csrf\b/';
    }
    public function compile(string $source): string
    {
        return preg_replace('/@csrf\b/', '<?= csrf_field() ?>', $source) ?? $source;
    }
}
