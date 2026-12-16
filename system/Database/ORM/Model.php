<?php

declare(strict_types=1);

namespace CV\System\Database\ORM;

use CV\System\Database\Connections\ConnectionManager;
use CV\System\Database\Contracts\ConnectionInterface;
use CV\System\Database\ORM\Casts\AttributeCaster;
use CV\System\Database\ORM\Contracts\ModelInterface;
use CV\System\Database\ORM\Exceptions\MassAssignmentException;
use CV\System\Database\ORM\Exceptions\ModelException;
use CV\System\Database\ORM\Relations\BelongsTo;
use CV\System\Database\ORM\Relations\BelongsToMany;
use CV\System\Database\ORM\Relations\HasMany;
use CV\System\Database\ORM\Relations\HasOne;
use DateTimeInterface;
use JsonSerializable;
use Closure;
use LogicException;

abstract class Model implements ModelInterface, JsonSerializable
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected string $connection = '';
    protected array $fillable = [];
    protected array $guarded = ['*'];
    protected array $hidden = [];
    protected array $visible = [];
    protected array $casts = [];
    protected bool $timestamps = true;

    /** @var ConnectionManager|null */
    private static ?Closure $connectionResolver = null;

    protected array $attributes = [];
    protected array $original = [];
    protected array $relations = [];
    protected bool $exists = false;

    public function __construct(array $attributes = [])
    {
        if ($attributes !== []) $this->fill($attributes);
    }

    public static function setConnectionManager(ConnectionManager $manager): void
    {
        self::$connectionResolver = static fn (?string $name = null): ConnectionInterface => $manager->connection($name);
    }

    public static function setConnectionResolver(callable $resolver): void
    {
        self::$connectionResolver = Closure::fromCallable($resolver);
    }

    public static function query(): ModelQuery
    {
        $model = new static();
        return new ModelQuery(static::class, $model->getConnection());
    }

    public static function all(): ModelCollection { return static::query()->get(); }
    public static function find(mixed $id): ?static { return static::query()->find($id); }
    public static function where(string $column, mixed $operator, mixed $value = null): ModelQuery
    {
        $query = static::query();
        return func_num_args() === 2 ? $query->where($column, $operator) : $query->where($column, $operator, $value);
    }
    public static function create(array $attributes): static
    {
        $model = new static();
        $model->fill($attributes)->save();
        return $model;
    }

    /** @param array<string, mixed> $attributes */
    public static function newFromDatabase(array $attributes): static
    {
        $model = new static();
        $model->setRawAttributes($attributes, true);
        return $model;
    }

    public function getConnection(): ConnectionInterface
    {
        if (self::$connectionResolver === null) {
            throw new LogicException('The ORM connection resolver has not been initialized. Create the Application before using models.');
        }
        return (self::$connectionResolver)($this->connection !== '' ? $this->connection : null);
    }

    public function getTable(): string
    {
        if ($this->table !== '') return $this->table;
        $short = (new \ReflectionClass($this))->getShortName();
        $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $short));
        return str_ends_with($snake, 's') ? $snake : $snake . 's';
    }

    public function getKeyName(): string { return $this->primaryKey; }
    public function getKey(): mixed { return $this->attributes[$this->primaryKey] ?? null; }
    public function exists(): bool { return $this->exists; }
    public function getAttributes(): array { return $this->attributes; }
    public function getOriginal(): array { return $this->original; }
    public function getAttribute(string $key): mixed
    {
        if (array_key_exists($key, $this->attributes)) {
            $value = $this->attributes[$key];
            return isset($this->casts[$key]) ? AttributeCaster::cast($value, $this->casts[$key]) : $value;
        }
        if (array_key_exists($key, $this->relations)) return $this->relations[$key];
        if (method_exists($this, $key)) {
            $relation = $this->{$key}();
            if (method_exists($relation, 'getResults')) return $this->relations[$key] = $relation->getResults();
        }
        return null;
    }

    public function setAttribute(string $key, mixed $value): static
    {
        $this->attributes[$key] = isset($this->casts[$key])
            ? AttributeCaster::serialize($value, $this->casts[$key])
            : ($value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value);
        return $this;
    }

    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            if ($this->isFillable((string) $key)) {
                $this->setAttribute((string) $key, $value);
                continue;
            }
            if ($this->guarded === ['*']) throw new MassAssignmentException("Attribute [{$key}] is not mass assignable on " . static::class . '.');
        }
        return $this;
    }

    public function forceFill(array $attributes): static
    {
        foreach ($attributes as $key => $value) $this->setAttribute((string) $key, $value);
        return $this;
    }

    private function isFillable(string $key): bool
    {
        if (in_array($key, $this->fillable, true)) return true;
        if ($this->guarded === []) return true;
        return !in_array('*', $this->guarded, true) && !in_array($key, $this->guarded, true);
    }

    public function save(): bool
    {
        $now = date('Y-m-d H:i:s');
        if ($this->timestamps) {
            if (!$this->exists && !array_key_exists('created_at', $this->attributes)) $this->attributes['created_at'] = $now;
            $this->attributes['updated_at'] = $now;
        }

        if (!$this->exists) {
            $values = $this->attributes;
            unset($values[$this->primaryKey]);
            if ($values === []) throw new ModelException('Cannot insert a model without attributes.');
            $id = $this->getConnection()->table($this->getTable())->insert($values);
            if ($id !== false && $id !== '') $this->attributes[$this->primaryKey] = ctype_digit((string) $id) ? (int) $id : $id;
            $this->exists = true;
        } else {
            $dirty = $this->getDirty();
            if ($dirty !== []) $this->getConnection()->table($this->getTable())->where($this->primaryKey, $this->getKey())->update($dirty);
        }

        $this->syncOriginal();
        return true;
    }

    public function update(array $attributes): bool
    {
        $this->fill($attributes);
        return $this->save();
    }

    public function delete(): bool
    {
        if (!$this->exists || $this->getKey() === null) return false;
        $affected = $this->getConnection()->table($this->getTable())->where($this->primaryKey, $this->getKey())->delete();
        $this->exists = false;
        return $affected > 0;
    }

    public function refresh(): static
    {
        if (!$this->exists) return $this;
        $fresh = static::query()->find($this->getKey());
        if ($fresh !== null) $this->setRawAttributes($fresh->getAttributes(), true);
        $this->relations = [];
        return $this;
    }

    public function getDirty(): array
    {
        $dirty = [];
        foreach ($this->attributes as $key => $value) {
            if (!array_key_exists($key, $this->original) || $this->original[$key] !== $value) $dirty[$key] = $value;
        }
        return $dirty;
    }

    public function syncOriginal(): static { $this->original = $this->attributes; return $this; }
    public function setRawAttributes(array $attributes, bool $sync = false): static
    {
        $this->attributes = $attributes;
        $this->exists = true;
        if ($sync) $this->syncOriginal();
        return $this;
    }

    public function hasOne(string $related, ?string $foreignKey = null, ?string $localKey = null): HasOne
    {
        $foreignKey ??= $this->foreignKeyFor();
        return new HasOne($this, new $related(), $foreignKey, $localKey ?? $this->getKeyName());
    }
    public function hasMany(string $related, ?string $foreignKey = null, ?string $localKey = null): HasMany
    {
        $foreignKey ??= $this->foreignKeyFor();
        return new HasMany($this, new $related(), $foreignKey, $localKey ?? $this->getKeyName());
    }
    public function belongsTo(string $related, ?string $foreignKey = null, ?string $ownerKey = null): BelongsTo
    {
        $relatedModel = new $related();
        $foreignKey ??= strtolower((new \ReflectionClass($relatedModel))->getShortName()) . '_id';
        return new BelongsTo($this, $relatedModel, $foreignKey, $ownerKey ?? $relatedModel->getKeyName());
    }
    public function belongsToMany(string $related, string $pivotTable, ?string $foreignPivotKey = null, ?string $relatedPivotKey = null): BelongsToMany
    {
        $relatedModel = new $related();
        $foreignPivotKey ??= strtolower((new \ReflectionClass($this))->getShortName()) . '_id';
        $relatedPivotKey ??= strtolower((new \ReflectionClass($relatedModel))->getShortName()) . '_id';
        return new BelongsToMany($this, $relatedModel, $pivotTable, $foreignPivotKey, $relatedPivotKey);
    }

    private function foreignKeyFor(): string
    {
        return strtolower((new \ReflectionClass($this))->getShortName()) . '_id';
    }

    public function toArray(): array
    {
        $data = [];
        foreach ($this->attributes as $key => $value) {
            if ($this->visible !== [] && !in_array($key, $this->visible, true)) continue;
            if (in_array($key, $this->hidden, true)) continue;
            $data[$key] = isset($this->casts[$key]) ? AttributeCaster::cast($value, $this->casts[$key]) : $value;
            if ($data[$key] instanceof DateTimeInterface) $data[$key] = $data[$key]->format(DateTimeInterface::ATOM);
        }
        foreach ($this->relations as $key => $value) {
            $data[$key] = $value instanceof Model ? $value->toArray() : ($value instanceof ModelCollection ? $value->toArray() : $value);
        }
        return $data;
    }

    public function jsonSerialize(): array { return $this->toArray(); }
    public function __get(string $key): mixed { return $this->getAttribute($key); }
    public function __set(string $key, mixed $value): void { $this->setAttribute($key, $value); }
    public function __isset(string $key): bool { return $this->getAttribute($key) !== null; }
    public function __call(string $method, array $arguments): mixed
    {
        if (method_exists($this, $method)) return $this->{$method}(...$arguments);
        throw new ModelException('Undefined model method [' . $method . '] on ' . static::class . '.');
    }
}
