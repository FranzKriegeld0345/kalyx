<?php

declare(strict_types=1);

namespace Kalyx\Db\Schema;

/**
 * What a table should look like (Schema::create) or how it changes (Schema::table).
 * The column types are the same on every database; each dialect turns them into its own
 * SQL types (boolean is TINYINT(1) on MySQL, BOOLEAN on PostgreSQL, INTEGER on SQLite).
 */
final class Blueprint
{
    /** @var list<Column> */
    public private(set) array $columns = [];

    /** @var list<array{type: 'index'|'unique', columns: list<string>, name: string}> */
    public private(set) array $indexes = [];

    /** @var list<string> */
    public private(set) array $primary = [];

    /** @var list<string> */
    public private(set) array $dropColumns = [];

    /** @var list<string> */
    public private(set) array $dropIndexes = [];

    /** @var array<string, string> */
    public private(set) array $renameColumns = [];

    public function __construct(
        public readonly string $table,
        public readonly bool $creating,
    ) {
    }

    /** Auto-incrementing big integer primary key. */
    public function id(string $name = 'id'): Column
    {
        $column = $this->add($name, 'bigInteger')->unsigned();
        $column->autoIncrement = true;
        $column->primary = true;

        return $column;
    }

    /** Unsigned big integer for a foreign key to an id() column. Add ->constrained('table'). */
    public function foreignId(string $name): Column
    {
        return $this->add($name, 'bigInteger')->unsigned();
    }

    public function string(string $name, int $length = 255): Column
    {
        return $this->add($name, 'string', ['length' => $length]);
    }

    public function char(string $name, int $length): Column
    {
        return $this->add($name, 'char', ['length' => $length]);
    }

    public function text(string $name): Column
    {
        return $this->add($name, 'text');
    }

    /** Up to 16 MB on MySQL (plain text is 64 KB there); the same as text elsewhere. */
    public function mediumText(string $name): Column
    {
        return $this->add($name, 'mediumText');
    }

    public function longText(string $name): Column
    {
        return $this->add($name, 'longText');
    }

    public function integer(string $name): Column
    {
        return $this->add($name, 'integer');
    }

    public function smallInteger(string $name): Column
    {
        return $this->add($name, 'smallInteger');
    }

    public function bigInteger(string $name): Column
    {
        return $this->add($name, 'bigInteger');
    }

    public function boolean(string $name): Column
    {
        return $this->add($name, 'boolean');
    }

    public function decimal(string $name, int $precision = 10, int $scale = 2): Column
    {
        return $this->add($name, 'decimal', ['precision' => $precision, 'scale' => $scale]);
    }

    public function float(string $name): Column
    {
        return $this->add($name, 'float');
    }

    public function date(string $name): Column
    {
        return $this->add($name, 'date');
    }

    /** Date and time without a time zone: store UTC or one fixed zone. */
    public function dateTime(string $name): Column
    {
        return $this->add($name, 'dateTime');
    }

    public function time(string $name): Column
    {
        return $this->add($name, 'time');
    }

    public function json(string $name): Column
    {
        return $this->add($name, 'json');
    }

    public function uuid(string $name): Column
    {
        return $this->add($name, 'uuid');
    }

    /** Nullable created_at and updated_at. Nothing fills them by itself: the code that writes the row does. */
    public function timestamps(): void
    {
        $this->dateTime('created_at')->nullable();
        $this->dateTime('updated_at')->nullable();
    }

    /**
     * @param string|list<string> $columns
     */
    public function index(string|array $columns, ?string $name = null): void
    {
        $this->addIndex('index', (array) $columns, $name);
    }

    /**
     * @param string|list<string> $columns
     */
    public function unique(string|array $columns, ?string $name = null): void
    {
        $this->addIndex('unique', (array) $columns, $name);
    }

    /**
     * A primary key over several columns. For a single id column use id().
     *
     * @param list<string> $columns
     */
    public function primary(array $columns): void
    {
        $this->primary = $columns;
    }

    public function dropColumn(string ...$names): void
    {
        $this->dropColumns = [...$this->dropColumns, ...array_values($names)];
    }

    public function dropIndex(string $name): void
    {
        $this->dropIndexes[] = $name;
    }

    public function renameColumn(string $from, string $to): void
    {
        $this->renameColumns[$from] = $to;
    }

    /**
     * The name an index gets when none is given: posts_slug_unique. Kept within 60
     * characters, the shortest limit of the supported databases (MySQL: 64).
     *
     * @param list<string> $columns
     */
    public static function indexName(string $table, array $columns, string $type): string
    {
        $name = strtolower(preg_replace('/[^A-Za-z0-9_]/', '_', $table . '_' . implode('_', $columns) . '_' . $type) ?? '');

        return strlen($name) <= 60 ? $name : substr($name, 0, 51) . '_' . substr(md5($name), 0, 8);
    }

    /**
     * Column-level ->unique() and ->index() as table indexes, plus the table-level ones.
     *
     * @return list<array{type: 'index'|'unique', columns: list<string>, name: string}>
     */
    public function allIndexes(): array
    {
        $indexes = [];

        foreach ($this->columns as $column) {
            foreach (['unique' => $column->unique, 'index' => $column->index] as $type => $wanted) {
                if ($wanted) {
                    $indexes[] = ['type' => $type, 'columns' => [$column->name], 'name' => self::indexName($this->table, [$column->name], $type)];
                }
            }
        }

        return [...$indexes, ...$this->indexes];
    }

    /**
     * @param array{length?: int, precision?: int, scale?: int} $parameters
     */
    private function add(string $name, string $type, array $parameters = []): Column
    {
        $column = new Column($name, $type, $parameters);
        $this->columns[] = $column;

        return $column;
    }

    /**
     * @param 'index'|'unique' $type
     * @param list<string> $columns
     */
    private function addIndex(string $type, array $columns, ?string $name): void
    {
        $this->indexes[] = ['type' => $type, 'columns' => $columns, 'name' => $name ?? self::indexName($this->table, $columns, $type)];
    }
}
