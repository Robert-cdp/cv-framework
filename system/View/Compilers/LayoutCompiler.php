<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class LayoutCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@extends\b/';
    }
    public function compile(string $source): string
    {
        return $this->replace($source, ['/@extends\([\'\"]([^\'\"]+)[\'\"]\)/' => '<?php $__view->extend(\'$1\'); ?>']);
    }
}
