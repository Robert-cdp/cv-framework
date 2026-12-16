<?php

declare(strict_types=1);

namespace CV\System\Database\ORM\Casts;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class AttributeCaster
{
    public static function cast(mixed $value, string $type): mixed
    {
        if ($value === null) return null;

        return match ($type) {
            'int', 'integer' => (int) $value,
            'float', 'double', 'real' => (float) $value,
            'bool', 'boolean' => (bool) $value,
            'string' => (string) $value,
            'array', 'json' => is_array($value) ? $value : (json_decode((string) $value, true) ?? []),
            'object' => is_object($value) ? $value : (object) (json_decode((string) $value, true) ?? []),
            'date', 'datetime' => $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string) $value),
            default => throw new InvalidArgumentException("Unsupported model cast [{$type}]."),
        };
    }

    public static function serialize(mixed $value, string $type): mixed
    {
        if ($value === null) return null;
        if (in_array($type, ['array', 'json', 'object'], true)) return json_encode($value, JSON_THROW_ON_ERROR);
        if (in_array($type, ['date', 'datetime'], true) && $value instanceof DateTimeInterface) return $value->format('Y-m-d H:i:s');
        return $value;
    }
}
