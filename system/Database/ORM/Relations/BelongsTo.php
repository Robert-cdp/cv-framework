<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Relations;

use CV\System\Database\ORM\Model;

final class BelongsTo extends Relation
{
    public function getResults(): ?Model
    {
        $foreignValue = $this->parent->{$this->foreignKey};
        return $foreignValue === null ? null : $this->related::query()->where($this->localKey, $foreignValue)->first();
    }

    public function associate(Model $model): Model
    {
        $this->parent->{$this->foreignKey} = $model->{$this->localKey};
        return $this->parent;
    }

    public function dissociate(): Model
    {
        $this->parent->{$this->foreignKey} = null;
        return $this->parent;
    }
}
