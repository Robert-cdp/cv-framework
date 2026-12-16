<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class SectionCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@(?:section|endsection|yield)\b/';
    }
    public function compile(string $source): string
    {
        $source = $this->replace($source, [
            '/@section\([\'\"]([^\'\"]+)[\'\"]\)/' => '<?php $__view->startSection(\'$1\'); ?>',
            '/@endsection\b/' => '<?php $__view->stopSection(); ?>',
        ]);
        return preg_replace_callback('/@yield\([\'\"]([^\'\"]+)[\'\"](?:\s*,\s*([^)]+))?\)/', static function (array $m): string {
            $default = $m[2] ?? "''";
            return '<?= $__view->yieldSection(\'' . $m[1] . '\', ' . $default . ') ?>';
        }, $source) ?? $source;
    }
}
