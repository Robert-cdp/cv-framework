<?php

declare(strict_types=1);

namespace CV\System\Database\ORM;

use ArrayAccess;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Traversable;

/** @implements ArrayAccess<int, Model> @implements IteratorAggregate<int, Model> */
final class ModelCollection implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable
{
    /** @param list<Model> $items */
    public function __construct(private array $items = []) {}

    public function all(): array { return $this->items; }
    public function first(): ?Model { return $this->items[0] ?? null; }
    public function isEmpty(): bool { return $this->items === []; }
    public function count(): int { return count($this->items); }
    public function getIterator(): Traversable { yield from $this->items; }
    public function jsonSerialize(): array { return array_map(static fn (Model $model) => $model->toArray(), $this->items); }
    public function toArray(): array { return $this->jsonSerialize(); }
    public function offsetExists(mixed $offset): bool { return isset($this->items[$offset]); }
    public function offsetGet(mixed $offset): ?Model { return $this->items[$offset] ?? null; }
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (!$value instanceof Model) throw new \InvalidArgumentException('ModelCollection only accepts Model instances.');
        if ($offset === null) $this->items[] = $value; else $this->items[$offset] = $value;
    }
    public function offsetUnset(mixed $offset): void { unset($this->items[$offset]); }
}
