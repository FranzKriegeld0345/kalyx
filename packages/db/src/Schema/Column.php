<?php

declare(strict_types=1);

namespace Kalyx\Db\Schema;

use Kalyx\Db\Raw;

/**
 * One column in a Blueprint. The fluent methods change it in place:
 *
 *     $table->string('email')->unique();
 *     $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
 */
final class Column
{
    public bool $nullable = false;
    public bool $hasDefault = false;
    public mixed $default = null;
    public bool $unsigned = false;
    public bool $autoIncrement = false;
    public bool $primary = false;
    public bool $unique = false;
    public bool $index = false;
    public ?string $referencesTable = null;
    public string $referencesColumn = 'id';
    public ?string $onDelete = null;
    public ?string $onUpdate = null;

    /**
     * @param array{length?: int, precision?: int, scale?: int} $parameters
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly array $parameters = [],
    ) {
    }

    public function nullable(bool $nullable = true): self
    {
        $this->nullable = $nullable;

        return $this;
    }

    /** A default value: a scalar, null, or Raw for SQL like CURRENT_TIMESTAMP. */
    public function default(string|int|float|bool|Raw|null $value): self
    {
        $this->hasDefault = true;
        $this->default = $value;

        return $this;
    }

    public function unsigned(): self
    {
        $this->unsigned = true;

        return $this;
    }

    public function unique(): self
    {
        $this->unique = true;

        return $this;
    }

    public function index(): self
    {
        $this->index = true;

        return $this;
    }

    /** A foreign key to $table.$column. */
    public function references(string $table, string $column = 'id'): self
    {
        $this->referencesTable = $table;
        $this->referencesColumn = $column;

        return $this;
    }

    /** Shortcut for foreignId(): a foreign key to $table.id. */
    public function constrained(string $table): self
    {
        return $this->references($table);
    }

    public function cascadeOnDelete(): self
    {
        $this->onDelete = 'CASCADE';

        return $this;
    }

    public function nullOnDelete(): self
    {
        $this->onDelete = 'SET NULL';

        return $this;
    }

    public function restrictOnDelete(): self
    {
        $this->onDelete = 'RESTRICT';

        return $this;
    }

    public function cascadeOnUpdate(): self
    {
        $this->onUpdate = 'CASCADE';

        return $this;
    }
}
