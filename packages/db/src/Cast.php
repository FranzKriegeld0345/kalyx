<?php

declare(strict_types=1);

namespace Kalyx\Db;

/**
 * Values read from a database row, converted with checks. Drivers differ: a COUNT(*) can
 * arrive as int or as "3".
 *
 * @internal
 */
final class Cast
{
    public static function int(mixed $value): int
    {
        return match (true) {
            is_int($value) => $value,
            $value === null => 0,
            is_numeric($value) => (int) $value,
            is_bool($value) => (int) $value,
            default => throw new \UnexpectedValueException(sprintf('Expected a number from the database, got %s.', get_debug_type($value))),
        };
    }

    public static function string(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            $value === null => '',
            is_scalar($value) => (string) $value,
            default => throw new \UnexpectedValueException(sprintf('Expected text from the database, got %s.', get_debug_type($value))),
        };
    }
}
