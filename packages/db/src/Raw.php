<?php

declare(strict_types=1);

namespace Kalyx\Db;

/**
 * SQL written by hand, put into a query as it is. Values go in $bindings, never into $sql:
 *
 *     $db->table('vods')->select('id', new Raw('COUNT(*) AS views'))
 *     $db->table('vods')->where('created_at', '>', new Raw('NOW() - INTERVAL ? DAY', [7]))
 *
 * Raw is the only way to put SQL into a query, so a search for "Raw" finds every place
 * where SQL is written by hand.
 */
final readonly class Raw
{
    /**
     * @param list<mixed> $bindings
     */
    public function __construct(
        public string $sql,
        public array $bindings = [],
    ) {
    }
}
