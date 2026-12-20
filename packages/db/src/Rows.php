<?php

declare(strict_types=1);

namespace Kalyx\Db;

/**
 * Helpers for lists of rows, mostly to load related rows in one query instead of one per
 * parent (the "N+1" problem):
 *
 *     $posts = $db->table('posts')->get();
 *     $tags = Rows::groupBy($db->table('post_tags')->whereIn('post_id', Rows::pluck($posts, 'id'))->get(), 'post_id');
 *     foreach ($posts as $post) { $tagsOfPost = $tags[$post['id']] ?? []; }
 */
final class Rows
{
    /**
     * @param list<array<string, mixed>> $rows
     * @return list<mixed> The values of one column, without duplicates.
     */
    public static function pluck(array $rows, string $column): array
    {
        $values = [];

        foreach ($rows as $row) {
            $values[] = $row[$column] ?? null;
        }

        return array_values(array_unique($values, SORT_REGULAR));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<array-key, array<string, mixed>> The rows by the value of one column (last one wins).
     */
    public static function keyBy(array $rows, string $column): array
    {
        $keyed = [];

        foreach ($rows as $row) {
            $keyed[self::key($row, $column)] = $row;
        }

        return $keyed;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<array-key, list<array<string, mixed>>> The rows grouped by the value of one column.
     */
    public static function groupBy(array $rows, string $column): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groups[self::key($row, $column)][] = $row;
        }

        return $groups;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function key(array $row, string $column): int|string
    {
        $value = $row[$column] ?? null;

        return match (true) {
            is_int($value), is_string($value) => $value,
            is_scalar($value) => (string) $value,
            default => throw new \InvalidArgumentException(sprintf('Column "%s" cannot be used as a key: it is %s.', $column, get_debug_type($value))),
        };
    }
}
