<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Relations;

use CV\System\Database\ORM\Model;
use CV\System\Database\ORM\ModelCollection;
use InvalidArgumentException;

final class BelongsToMany
{
    public function __construct(
        private readonly Model $parent,
        private readonly Model $related,
        private readonly string $pivotTable,
        private readonly string $foreignPivotKey,
        private readonly string $relatedPivotKey
    ) {}

    public function getResults(): ModelCollection
    {
        $ids = $this->parent->getConnection()->table($this->pivotTable)
            ->where($this->foreignPivotKey, $this->parent->getKey())
            ->select([$this->relatedPivotKey])->get();
        $keys = array_values(array_filter(array_map(fn (array $row) => $row[$this->relatedPivotKey] ?? null, $ids), static fn ($id) => $id !== null));
        return $keys === [] ? new ModelCollection() : $this->related::query()->whereIn($this->related->getKeyName(), $keys)->get();
    }

    public function attach(int|string|Model $id, array $pivotAttributes = []): void
    {
        $relatedId = $id instanceof Model ? $id->getKey() : $id;
        if ($relatedId === null) throw new InvalidArgumentException('A related model must have a primary key before attaching.');
        $this->parent->getConnection()->table($this->pivotTable)->insert([
            $this->foreignPivotKey => $this->parent->getKey(),
            $this->relatedPivotKey => $relatedId,
            ...$pivotAttributes,
        ]);
    }

    public function detach(int|string|Model|null $id = null): int
    {
        $query = $this->parent->getConnection()->table($this->pivotTable)->where($this->foreignPivotKey, $this->parent->getKey());
        if ($id !== null) $query->where($this->relatedPivotKey, $id instanceof Model ? $id->getKey() : $id);
        return $query->delete();
    }
}
