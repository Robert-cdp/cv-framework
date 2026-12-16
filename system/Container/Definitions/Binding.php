<?php

declare(strict_types=1);

namespace CV\System\Container\Definitions;

final class Binding
{
    public const TRANSIENT = 'transient';
    public const SINGLETON = 'singleton';
    public const SCOPED = 'scoped';

    public function __construct(
        public readonly mixed $concrete,
        public readonly string $lifetime = self::TRANSIENT
    ) {
    }
}
