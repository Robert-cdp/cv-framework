<?php

declare(strict_types=1);

namespace CV\System\View\Contracts;

interface DirectiveCompilerInterface
{
    public function hasSyntax(string $source): bool;
    public function compile(string $source): string;
}
