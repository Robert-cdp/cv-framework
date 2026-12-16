<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

use CV\System\View\Contracts\DirectiveCompilerInterface;

abstract class AbstractCompiler implements DirectiveCompilerInterface
{
    protected function replace(string $source, array $patterns): string
    {
        foreach ($patterns as $pattern => $replacement) {
            $result = preg_replace($pattern, $replacement, $source);
            if ($result === null) throw new \RuntimeException('Error al compilar una directiva: ' . preg_last_error_msg());
            $source = $result;
        }
        return $source;
    }
    public function hasSyntax(string $source): bool
    {
        return preg_match($this->syntaxPattern(), $source) === 1;
    }
    abstract protected function syntaxPattern(): string;
}
