<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class IncludeCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@include\b/';
    }
    public function compile(string $source): string
    {
        return $this->replace($source, ['/@include\([\'\"]([^\'\"]+)[\'\"]\)/' => '<?= $__view->includeView(\'$1\', get_defined_vars()) ?>']);
    }
}
