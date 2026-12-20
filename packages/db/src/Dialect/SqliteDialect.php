<?php

declare(strict_types=1);

namespace Kalyx\Db\Dialect;

use Kalyx\Db\Schema\Column;

/** SQLite 3.35 or newer (DROP COLUMN, RETURNING). */
final class SqliteDialect extends Dialect
{
    public function name(): string
    {
        return 'sqlite';
    }

    public function transactionalDdl(): bool
    {
        return true;
    }

    public function limit(?int $limit, ?int $offset): string
    {
        // SQLite has no OFFSET without LIMIT; -1 means "no limit".
        return parent::limit($limit ?? ($offset !== null && $offset > 0 ? -1 : null), $offset);
    }

    public function value(mixed $value): mixed
    {
        return is_bool($value) ? (int) $value : parent::value($value);
    }

    public function hasTableSql(): string
    {
        return "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?";
    }

    public function hasColumnSql(): string
    {
        return 'SELECT COUNT(*) FROM pragma_table_info(?) WHERE name = ?';
    }

    public function tablesSql(): string
    {
        return "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name";
    }

    protected function quoteSegment(string $segment): string
    {
        return '"' . $segment . '"';
    }

    protected function autoIncrementPrimary(Column $column): string
    {
        // Only "INTEGER PRIMARY KEY" becomes the rowid alias that SQLite numbers by itself.
        return $this->quote($column->name) . ' INTEGER PRIMARY KEY AUTOINCREMENT';
    }

    protected function addColumn(string $table, Column $column): array
    {
        // SQLite cannot add a constraint to an existing table, but accepts REFERENCES inline.
        $sql = 'ALTER TABLE ' . $this->quote($table) . ' ADD COLUMN ' . $this->columnDefinition($column);

        return [$column->referencesTable !== null ? $sql . ' ' . $this->referencesClause($column) : $sql];
    }

    protected function type(Column $column): string
    {
        return match ($column->type) {
            'bigInteger', 'integer', 'smallInteger', 'boolean' => 'INTEGER',
            'string' => 'VARCHAR(' . self::length($column) . ')',
            'char' => 'CHAR(' . self::length($column) . ')',
            'text', 'mediumText', 'longText', 'json' => 'TEXT',
            'decimal' => 'NUMERIC',
            'float' => 'REAL',
            'date' => 'DATE',
            'dateTime' => 'DATETIME',
            'time' => 'TIME',
            'uuid' => 'VARCHAR(36)',
            default => throw new \InvalidArgumentException(sprintf('Unknown column type "%s".', $column->type)),
        };
    }
}
