<?php

declare(strict_types=1);

namespace CV\System\View;

use CV\System\View\Contracts\DirectiveCompilerInterface;
use CV\System\View\Compilers\{
    AssetCompiler,
    ConditionalCompiler,
    CsrfCompiler,
    EchoCompiler,
    IncludeCompiler,
    LayoutCompiler,
    LoopCompiler,
    SectionCompiler,
    ViteCompiler
};

final class ViewCompiler
{
    /** @var DirectiveCompilerInterface[] */
    private array $compilers = [];

    public function __construct(bool $registerDefaults = true)
    {
        if ($registerDefaults) {
            foreach ([
                new EchoCompiler(),
                new LayoutCompiler(),
                new SectionCompiler(),
                new IncludeCompiler(),
                new ConditionalCompiler(),
                new LoopCompiler(),
                new AssetCompiler(),
                new CsrfCompiler(),
                new ViteCompiler(),
            ] as $compiler) {
                $this->register($compiler);
            }
        }
    }

    public function register(DirectiveCompilerInterface $compiler): self
    {
        $this->compilers[] = $compiler;

        return $this;
    }

    public function hasTemplateSyntax(string $source): bool
    {
        foreach ($this->compilers as $compiler) {
            if ($compiler->hasSyntax($source)) {
                return true;
            }
        }

        return false;
    }

    public function compile(string $source): string
    {
        foreach ($this->compilers as $compiler) {
            $source = $compiler->compile($source);
        }

        return "<?php /* CV View Engine compiled file */ ?>\n" . $source;
    }
}