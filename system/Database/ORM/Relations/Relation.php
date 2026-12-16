<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Relations;

use CV\System\Database\ORM\Model;

abstract class Relation
{
    public function __construct(
        protected readonly Model $parent,
        protected readonly Model $related,
        protected readonly string $foreignKey,
        protected readonly string $localKey
    ) {}

    abstract public function getResults(): mixed;
}
