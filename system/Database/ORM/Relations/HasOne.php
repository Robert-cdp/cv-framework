<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Relations;

use CV\System\Database\ORM\Model;

final class HasOne extends Relation
{
    public function getResults(): ?Model
    {
        return $this->related::query()->where($this->foreignKey, $this->parent->{$this->localKey})->first();
    }

    public function create(array $attributes): Model
    {
        $attributes[$this->foreignKey] = $this->parent->{$this->localKey};
        return $this->related::create($attributes);
    }
}
