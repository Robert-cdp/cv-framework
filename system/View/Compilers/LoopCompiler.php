<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class LoopCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@(?:foreach|endforeach|for|endfor|while|endwhile)\b/';
    }
    public function compile(string $source): string
    {
        return $this->replace($source, [
            '/@foreach\s*\(((?:[^()]|\([^()]*\))*)\)/' => '<?php foreach ($1): ?>',
            '/@endforeach\b/' => '<?php endforeach; ?>',
            '/@for\s*\(((?:[^()]|\([^()]*\))*)\)/' => '<?php for ($1): ?>',
            '/@endfor\b/' => '<?php endfor; ?>',
            '/@while\s*\(((?:[^()]|\([^()]*\))*)\)/' => '<?php while ($1): ?>',
            '/@endwhile\b/' => '<?php endwhile; ?>',
        ]);
    }
}
