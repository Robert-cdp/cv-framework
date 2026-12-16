<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class AssetCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@(?:asset|url)\b/';
    }
    public function compile(string $source): string
    {
        return $this->replace($source, [
            '/@asset\([\'\"]([^\'\"]+)[\'\"]\)/' => '<?= e(asset(\'$1\')) ?>',
            '/@url\([\'\"]([^\'\"]*)[\'\"]\)/' => '<?= e(url(\'$1\')) ?>',
        ]);
    }
}
