<?php

declare(strict_types=1);

namespace CV\System\Error\Contracts;

use Throwable;

interface ErrorLoggerInterface
{
    /** @param array<string, mixed> $context */
    public function log(Throwable $exception, array $context = []): string;
}
