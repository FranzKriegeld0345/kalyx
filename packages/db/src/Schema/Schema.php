<?php

declare(strict_types=1);

namespace Kalyx\Db\Schema;

use Kalyx\Db\Cast;
use Kalyx\Db\Connection;

/**
 * Creates and changes tables, the same way on every database:
 *
 *     $schema->create('posts', function (Blueprint $table): void {
 *         $table->id();
 *         $table->string('slug')->unique();
 *         $table->text('body');
 *         $table->timestamps();
 *     });
 */
final readonly class Schema
{
    public function __construct(public Connection $connection)
    {
    }

    /**
     * @param \Closure(Blueprint): void $define
     */
    public function create(string $table, \Closure $define): void
    {
        $blueprint = new Blueprint($table, true);
        $define($blueprint);

        if ($blueprint->columns === []) {
            throw new \InvalidArgumentException(sprintf('Table "%s" needs at least one column.', $table));
        }

        $this->run($this->connection->dialect->createTable($blueprint));
    }

    /**
     * Change an existing table: add, rename or drop columns and indexes.
     *
     * @param \Closure(Blueprint): void $define
     */
    public function table(string $table, \Closure $define): void
    {
        $blueprint = new Blueprint($table, false);
        $define($blueprint);

        $this->run($this->connection->dialect->alterTable($blueprint));
    }

    public function drop(string $table): void
    {
        $this->run([$this->connection->dialect->dropTable($table, false)]);
    }

    public function dropIfExists(string $table): void
    {
        $this->run([$this->connection->dialect->dropTable($table, true)]);
    }

    public function rename(string $from, string $to): void
    {
        $this->run([$this->connection->dialect->renameTable($from, $to)]);
    }

    public function hasTable(string $table): bool
    {
        return Cast::int($this->connection->scalar($this->connection->dialect->hasTableSql(), [$table])) > 0;
    }

    public function hasColumn(string $table, string $column): bool
    {
        return Cast::int($this->connection->scalar($this->connection->dialect->hasColumnSql(), [$table, $column])) > 0;
    }

    /**
     * @return list<string>
     */
    public function tables(): array
    {
        return array_map(
            static fn (array $row): string => is_scalar($row['name'] ?? null) ? (string) $row['name'] : '',
            $this->connection->select($this->connection->dialect->tablesSql()),
        );
    }

    /**
     * The statements create() would run, without running them.
     *
     * @param \Closure(Blueprint): void $define
     * @return list<string>
     */
    public function createSql(string $table, \Closure $define): array
    {
        $blueprint = new Blueprint($table, true);
        $define($blueprint);

        return $this->connection->dialect->createTable($blueprint);
    }

    /**
     * @param list<string> $statements
     */
    private function run(array $statements): void
    {
        foreach ($statements as $sql) {
            $this->connection->execute($sql);
        }
    }
}
