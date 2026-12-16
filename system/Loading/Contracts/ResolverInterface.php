<?php

declare(strict_types=1);

namespace CV\System\Loading\Contracts;

interface ResolverInterface
{
    public function resolve(string $class): ?string;
}
