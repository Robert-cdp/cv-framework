<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Relations;

use CV\System\Database\ORM\Model;
use CV\System\Database\ORM\ModelCollection;

final class HasMany extends Relation
{
    public function getResults(): ModelCollection
    {
        return $this->related::query()->where($this->foreignKey, $this->parent->{$this->localKey})->get();
    }

    public function create(array $attributes): Model
    {
        $attributes[$this->foreignKey] = $this->parent->{$this->localKey};
        return $this->related::create($attributes);
    }

    public function save(Model $model): bool
    {
        $model->{$this->foreignKey} = $this->parent->{$this->localKey};
        return $model->save();
    }
}
