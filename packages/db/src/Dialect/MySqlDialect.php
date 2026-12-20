<?php

declare(strict_types=1);

namespace Kalyx\Db\Dialect;

use Kalyx\Db\Schema\Column;

/** MySQL 8 and MariaDB 10.6 or newer. */
final class MySqlDialect extends Dialect
{
    public function __construct(
        private readonly string $charset = 'utf8mb4',
        private readonly string $collation = 'utf8mb4_unicode_ci',
    ) {
        foreach ([$charset, $collation] as $name) {
            if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
                throw new \InvalidArgumentException(sprintf('"%s" is not a valid MySQL charset or collation.', $name));
            }
        }
    }

    public function name(): string
    {
        return 'mysql';
    }

    public function transactionalDdl(): bool
    {
        return false;
    }

    public function limit(?int $limit, ?int $offset): string
    {
        // MySQL has no OFFSET without LIMIT; this is its documented "no limit".
        return parent::limit($limit ?? ($offset !== null && $offset > 0 ? PHP_INT_MAX : null), $offset);
    }

    public function upsert(array $uniqueBy, array $update): string
    {
        // VALUES() works on MySQL and MariaDB alike (MySQL 8.0.20+ only warns about it).
        $update = $update !== [] ? $update : [$uniqueBy[0]];
        $sets = array_map(fn (string $column): string => $this->quote($column) . ' = VALUES(' . $this->quote($column) . ')', $update);

        return ' ON DUPLICATE KEY UPDATE ' . implode(', ', $sets);
    }

    public function value(mixed $value): mixed
    {
        return is_bool($value) ? (int) $value : parent::value($value);
    }

    public function hasTableSql(): string
    {
        return 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?';
    }

    public function hasColumnSql(): string
    {
        return 'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?';
    }

    public function tablesSql(): string
    {
        return "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name";
    }

    protected function quoteSegment(string $segment): string
    {
        return '`' . $segment . '`';
    }

    protected function tableOptions(): string
    {
        return ' ENGINE = InnoDB DEFAULT CHARSET = ' . $this->charset . ' COLLATE = ' . $this->collation;
    }

    protected function dropIndex(string $table, string $index): string
    {
        return 'DROP INDEX ' . $this->quote($index) . ' ON ' . $this->quote($table);
    }

    protected function autoIncrementPrimary(Column $column): string
    {
        return $this->quote($column->name) . ' ' . $this->type($column) . ' NOT NULL AUTO_INCREMENT PRIMARY KEY';
    }

    protected function type(Column $column): string
    {
        $type = match ($column->type) {
            'bigInteger' => 'BIGINT',
            'integer' => 'INT',
            'smallInteger' => 'SMALLINT',
            'string' => 'VARCHAR(' . self::length($column) . ')',
            'char' => 'CHAR(' . self::length($column) . ')',
            'text' => 'TEXT',
            'mediumText' => 'MEDIUMTEXT',
            'longText' => 'LONGTEXT',
            'boolean' => 'TINYINT(1)',
            'decimal' => sprintf('DECIMAL(%d, %d)', $column->parameters['precision'] ?? 10, $column->parameters['scale'] ?? 2),
            'float' => 'DOUBLE',
            'date' => 'DATE',
            'dateTime' => 'DATETIME',
            'time' => 'TIME',
            'json' => 'JSON',
            'uuid' => 'CHAR(36)',
            default => throw new \InvalidArgumentException(sprintf('Unknown column type "%s".', $column->type)),
        };

        return $column->unsigned && in_array($column->type, ['bigInteger', 'integer', 'smallInteger'], true) ? $type . ' UNSIGNED' : $type;
    }
}
