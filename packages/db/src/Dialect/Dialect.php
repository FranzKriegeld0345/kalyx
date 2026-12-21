<?php

declare(strict_types=1);

namespace Kalyx\Db\Dialect;

use Kalyx\Db\Raw;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Column;

/**
 * Everything that differs between databases, in one place: identifier quoting, LIMIT,
 * upserts, returning new ids, column types and the schema statements. The query builder
 * and the migrations never write database-specific SQL themselves.
 */
abstract class Dialect
{
    /** mysql, pgsql or sqlite. */
    abstract public function name(): string;

    /** Whether CREATE/ALTER TABLE can be rolled back. MySQL commits them at once. */
    abstract public function transactionalDdl(): bool;

    abstract protected function quoteSegment(string $segment): string;

    /** The SQL type for a column, without NULL/DEFAULT. */
    abstract protected function type(Column $column): string;

    /** The whole definition of an auto-incrementing primary key column. */
    abstract protected function autoIncrementPrimary(Column $column): string;

    /** SQL with one binding (the table) that returns a count. */
    abstract public function hasTableSql(): string;

    /** SQL with two bindings (table, column) that returns a count. */
    abstract public function hasColumnSql(): string;

    /** SQL that returns the table names in a column called "name". */
    abstract public function tablesSql(): string;

    /**
     * Quote a column or table name: "posts", "posts.title", "posts.*", "title as heading".
     * Anything else is refused, so a name can never carry SQL.
     */
    public function quote(string $identifier): string
    {
        $identifier = trim($identifier);

        if (preg_match('/^(.+?)\s+as\s+(.+)$/i', $identifier, $match) === 1) {
            return $this->quote($match[1]) . ' AS ' . $this->quote($match[2]);
        }

        if ($identifier === '*') {
            return '*';
        }

        $segments = explode('.', $identifier);
        $quoted = [];

        foreach ($segments as $position => $segment) {
            if ($segment === '*' && $position === count($segments) - 1 && $position > 0) {
                $quoted[] = '*';
                continue;
            }

            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment) !== 1 || count($segments) > 3) {
                throw new \InvalidArgumentException(sprintf(
                    '"%s" is not a valid table or column name. Use letters, digits and "_", or Raw for an expression.',
                    $identifier,
                ));
            }

            $quoted[] = $this->quoteSegment($segment);
        }

        return implode('.', $quoted);
    }

    /**
     * @param list<string> $identifiers
     */
    public function quoteList(array $identifiers): string
    {
        return implode(', ', array_map($this->quote(...), $identifiers));
    }

    /** The operator for a case-insensitive LIKE. */
    public function like(): string
    {
        return 'LIKE';
    }

    public function limit(?int $limit, ?int $offset): string
    {
        $sql = $limit !== null ? ' LIMIT ' . $limit : '';

        return $offset !== null && $offset > 0 ? $sql . ' OFFSET ' . $offset : $sql;
    }

    /**
     * The end of an INSERT that updates the row instead when a unique key already exists.
     *
     * @param list<string> $uniqueBy
     * @param list<string> $update Columns to overwrite with the new values.
     */
    public function upsert(array $uniqueBy, array $update): string
    {
        if ($update === []) {
            return ' ON CONFLICT (' . $this->quoteList($uniqueBy) . ') DO NOTHING';
        }

        $sets = array_map(fn (string $column): string => $this->quote($column) . ' = excluded.' . $this->quote($column), $update);

        return ' ON CONFLICT (' . $this->quoteList($uniqueBy) . ') DO UPDATE SET ' . implode(', ', $sets);
    }

    /** Appended to an INSERT to get the new id back (PostgreSQL), or '' to use lastInsertId(). */
    public function returning(string $key): string
    {
        return '';
    }

    /** A value as PDO should bind it. */
    public function value(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \Stringable => (string) $value,
            is_array($value), is_object($value) => throw new \InvalidArgumentException(sprintf(
                'Cannot bind %s to a query: convert it first (json_encode for arrays).',
                get_debug_type($value),
            )),
            default => $value,
        };
    }

    /**
     * @return list<string>
     */
    public function createTable(Blueprint $table): array
    {
        $definitions = array_map($this->columnDefinition(...), $table->columns);

        if ($table->primary !== []) {
            $definitions[] = 'PRIMARY KEY (' . $this->quoteList($table->primary) . ')';
        }

        foreach ($table->columns as $column) {
            if ($column->referencesTable !== null) {
                $definitions[] = $this->foreignKey($column);
            }
        }

        return [
            'CREATE TABLE ' . $this->quote($table->table) . " (\n    " . implode(",\n    ", $definitions) . "\n)" . $this->tableOptions(),
            ...$this->createIndexes($table),
        ];
    }

    /**
     * @return list<string>
     */
    public function alterTable(Blueprint $table): array
    {
        $name = $this->quote($table->table);
        $statements = [];

        foreach ($table->dropIndexes as $index) {
            $statements[] = $this->dropIndex($table->table, $index);
        }

        foreach ($table->renameColumns as $from => $to) {
            $statements[] = 'ALTER TABLE ' . $name . ' RENAME COLUMN ' . $this->quote($from) . ' TO ' . $this->quote($to);
        }

        foreach ($table->dropColumns as $column) {
            $statements[] = 'ALTER TABLE ' . $name . ' DROP COLUMN ' . $this->quote($column);
        }

        foreach ($table->columns as $column) {
            $statements = [...$statements, ...$this->addColumn($table->table, $column)];
        }

        return [...$statements, ...$this->createIndexes($table)];
    }

    public function dropTable(string $table, bool $ifExists): string
    {
        return 'DROP TABLE ' . ($ifExists ? 'IF EXISTS ' : '') . $this->quote($table);
    }

    public function renameTable(string $from, string $to): string
    {
        return 'ALTER TABLE ' . $this->quote($from) . ' RENAME TO ' . $this->quote($to);
    }

    /** A default value or literal written into SQL. */
    public function literal(mixed $value): string
    {
        return match (true) {
            $value instanceof Raw => $value->sql,
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => "'" . str_replace("'", "''", $value) . "'",
            default => throw new \InvalidArgumentException(sprintf('Cannot write %s as an SQL literal.', get_debug_type($value))),
        };
    }

    protected function tableOptions(): string
    {
        return '';
    }

    protected function columnDefinition(Column $column): string
    {
        if ($column->autoIncrement && $column->primary) {
            return $this->autoIncrementPrimary($column);
        }

        $sql = $this->quote($column->name) . ' ' . $this->type($column) . ($column->nullable ? ' NULL' : ' NOT NULL');

        if ($column->hasDefault) {
            $sql .= ' DEFAULT ' . $this->literal($column->default);
        }

        return $column->primary ? $sql . ' PRIMARY KEY' : $sql;
    }

    protected function foreignKey(Column $column): string
    {
        return 'FOREIGN KEY (' . $this->quote($column->name) . ') ' . $this->referencesClause($column);
    }

    protected function referencesClause(Column $column): string
    {
        $sql = 'REFERENCES ' . $this->quote((string) $column->referencesTable) . ' (' . $this->quote($column->referencesColumn) . ')';
        $sql .= $column->onDelete !== null ? ' ON DELETE ' . $column->onDelete : '';

        return $column->onUpdate !== null ? $sql . ' ON UPDATE ' . $column->onUpdate : $sql;
    }

    /**
     * @return list<string>
     */
    protected function addColumn(string $table, Column $column): array
    {
        $statements = ['ALTER TABLE ' . $this->quote($table) . ' ADD COLUMN ' . $this->columnDefinition($column)];

        if ($column->referencesTable !== null) {
            $statements[] = 'ALTER TABLE ' . $this->quote($table) . ' ADD CONSTRAINT '
                . $this->quote(Blueprint::indexName($table, [$column->name], 'foreign')) . ' ' . $this->foreignKey($column);
        }

        return $statements;
    }

    protected function dropIndex(string $table, string $index): string
    {
        return 'DROP INDEX ' . $this->quote($index);
    }

    /**
     * @return list<string>
     */
    protected function createIndexes(Blueprint $table): array
    {
        return array_map(
            fn (array $index): string => 'CREATE ' . ($index['type'] === 'unique' ? 'UNIQUE ' : '') . 'INDEX '
                . $this->quote($index['name']) . ' ON ' . $this->quote($table->table) . ' (' . $this->quoteList($index['columns']) . ')',
            $table->allIndexes(),
        );
    }

    protected static function length(Column $column, int $default = 255): int
    {
        return $column->parameters['length'] ?? $default;
    }
}
