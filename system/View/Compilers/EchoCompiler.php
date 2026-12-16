<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class EchoCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/\{\{|\{!!/';
    }
    public function compile(string $source): string
    {
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $source) ?? $source;
        $source = preg_replace('/\{!!\s*(.*?)\s*!!\}/s', '<?= (string)($1) ?>', $source) ?? $source;
        return preg_replace('/\{\{\s*(.*?)\s*\}\}/s', '<?= e($1) ?>', $source) ?? $source;
    }
}
