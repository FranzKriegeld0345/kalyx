<?php

declare(strict_types=1);

namespace Kalyx\Db\Query;

use Kalyx\Db\Cast;
use Kalyx\Db\Connection;
use Kalyx\Db\Raw;

/**
 * A query on one table. Every method returns a new query, so a half-built query can be
 * passed around and extended without changing the original:
 *
 *     $published = $db->table('posts')->whereNotNull('published_at');
 *     $latest = $published->orderByDesc('published_at')->limit(5)->get();
 *     $count = $published->count();
 *
 * Values always become bindings. Table and column names are checked and quoted, so only
 * Raw can put hand-written SQL into a query.
 */
final class Query
{
    private const array OPERATORS = ['=', '!=', '<>', '<', '>', '<=', '>=', 'like', 'not like'];

    /** @var list<string|Raw> */
    private array $columns = [];

    private bool $distinct = false;

    /** @var list<array{sql: string, bindings: list<mixed>}> */
    private array $joins = [];

    /** @var list<array{boolean: 'AND'|'OR', sql: string, bindings: list<mixed>}> */
    private array $wheres = [];

    /** @var list<string> */
    private array $groups = [];

    /** @var list<array{sql: string, bindings: list<mixed>}> */
    private array $havings = [];

    /** @var list<string> */
    private array $orders = [];

    private ?int $limit = null;

    private ?int $offset = null;

    private bool $everyRow = false;

    public function __construct(
        public readonly Connection $connection,
        public readonly string $table,
    ) {
        $connection->dialect->quote($table);
    }

    public function select(string|Raw ...$columns): self
    {
        $query = clone $this;
        $query->columns = array_values($columns);

        return $query;
    }

    public function addSelect(string|Raw ...$columns): self
    {
        $query = clone $this;
        $query->columns = [...$query->columns, ...array_values($columns)];

        return $query;
    }

    public function distinct(): self
    {
        $query = clone $this;
        $query->distinct = true;

        return $query;
    }

    /**
     * where('status', 'live'), where('views', '>', 100), or where(fn (Query $q) => ...) for a
     * group in brackets. A null value with = or != becomes IS NULL / IS NOT NULL.
     */
    public function where(string|\Closure $column, mixed $operator = null, mixed $value = null): self
    {
        return $this->addWhere('AND', $column, $operator, $value, func_num_args());
    }

    public function orWhere(string|\Closure $column, mixed $operator = null, mixed $value = null): self
    {
        return $this->addWhere('OR', $column, $operator, $value, func_num_args());
    }

    /** Compare two columns: whereColumn('updated_at', '>', 'created_at'). */
    public function whereColumn(string $first, string $operator, string $second): self
    {
        $dialect = $this->connection->dialect;

        return $this->pushWhere('AND', $dialect->quote($first) . ' ' . self::operator($operator) . ' ' . $dialect->quote($second), []);
    }

    /**
     * @param array<mixed>|Query $values A list of values (keys are ignored), or a query that selects one column.
     */
    public function whereIn(string $column, array|Query $values): self
    {
        return $this->in($column, $values, false);
    }

    /**
     * @param array<mixed>|Query $values
     */
    public function whereNotIn(string $column, array|Query $values): self
    {
        return $this->in($column, $values, true);
    }

    public function whereNull(string $column): self
    {
        return $this->pushWhere('AND', $this->connection->dialect->quote($column) . ' IS NULL', []);
    }

    public function whereNotNull(string $column): self
    {
        return $this->pushWhere('AND', $this->connection->dialect->quote($column) . ' IS NOT NULL', []);
    }

    public function whereBetween(string $column, mixed $from, mixed $to): self
    {
        return $this->pushWhere('AND', $this->connection->dialect->quote($column) . ' BETWEEN ? AND ?', [$from, $to]);
    }

    /**
     * Rows where any of the columns contains $text. The text is matched as it is: % and _
     * in a search box mean themselves, not wildcards. Case-insensitive (ILIKE on
     * PostgreSQL; on SQLite only for ASCII letters).
     *
     * @param string|list<string> $columns
     */
    public function whereContains(string|array $columns, string $text): self
    {
        $columns = (array) $columns;

        if ($columns === []) {
            throw new \InvalidArgumentException('whereContains() needs at least one column.');
        }

        $dialect = $this->connection->dialect;
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
        $parts = array_map(static fn (string $column): string => $dialect->quote($column) . ' ' . $dialect->like() . " ? ESCAPE '!'", $columns);

        return $this->pushWhere('AND', '(' . implode(' OR ', $parts) . ')', array_fill(0, count($columns), $pattern));
    }

    /** Rows for which the subquery returns something. */
    public function whereExists(Query $query): self
    {
        return $this->pushWhere('AND', 'EXISTS (' . $query->toSql() . ')', $query->bindings());
    }

    /**
     * @param list<mixed> $bindings
     */
    public function whereRaw(string $sql, array $bindings = []): self
    {
        return $this->pushWhere('AND', '(' . $sql . ')', $bindings);
    }

    /**
     * Apply $change only when $condition is true, to keep optional filters readable:
     * ->when($search !== '', fn (Query $q) => $q->where('title', 'like', "%$search%"))
     *
     * @param \Closure(Query): Query $change
     */
    public function when(bool $condition, \Closure $change): self
    {
        return $condition ? $change($this) : $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $type = strtoupper($type);

        if (!in_array($type, ['INNER', 'LEFT', 'RIGHT', 'CROSS'], true)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a join type.', $type));
        }

        $dialect = $this->connection->dialect;
        $query = clone $this;
        $query->joins[] = [
            'sql' => $type . ' JOIN ' . $dialect->quote($table) . ' ON ' . $dialect->quote($first) . ' ' . self::operator($operator) . ' ' . $dialect->quote($second),
            'bindings' => [],
        ];

        return $query;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function groupBy(string ...$columns): self
    {
        $query = clone $this;
        $query->groups = [...$query->groups, ...array_map($this->connection->dialect->quote(...), array_values($columns))];

        return $query;
    }

    /**
     * @param list<mixed> $bindings
     */
    public function havingRaw(string $sql, array $bindings = []): self
    {
        $query = clone $this;
        $query->havings[] = ['sql' => '(' . $sql . ')', 'bindings' => $bindings];

        return $query;
    }

    public function orderBy(string|Raw $column, string $direction = 'asc'): self
    {
        $direction = strtoupper($direction);

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a sort direction: use asc or desc.', $direction));
        }

        $query = clone $this;
        $query->orders[] = ($column instanceof Raw ? $column->sql : $this->connection->dialect->quote($column)) . ' ' . $direction;

        return $query;
    }

    public function orderByDesc(string $column): self
    {
        return $this->orderBy($column, 'desc');
    }

    public function latest(string $column = 'created_at'): self
    {
        return $this->orderBy($column, 'desc');
    }

    public function oldest(string $column = 'created_at'): self
    {
        return $this->orderBy($column, 'asc');
    }

    public function limit(?int $limit): self
    {
        if ($limit !== null && $limit < 0) {
            throw new \InvalidArgumentException('A limit cannot be negative.');
        }

        $query = clone $this;
        $query->limit = $limit;

        return $query;
    }

    public function offset(?int $offset): self
    {
        if ($offset !== null && $offset < 0) {
            throw new \InvalidArgumentException('An offset cannot be negative.');
        }

        $query = clone $this;
        $query->offset = $offset;

        return $query;
    }

    public function forPage(int $page, int $perPage): self
    {
        return $this->limit(max(1, $perPage))->offset((max(1, $page) - 1) * max(1, $perPage));
    }

    /**
     * Allow update() and delete() without a where: they refuse by default, because a
     * forgotten where would change the whole table.
     */
    public function everyRow(): self
    {
        $query = clone $this;
        $query->everyRow = true;

        return $query;
    }

    // ---------------------------------------------------------------- reading

    /**
     * @return list<array<string, mixed>>
     */
    public function get(): array
    {
        return $this->connection->select($this->toSql(), $this->bindings());
    }

    /**
     * Every row turned into something else, usually a record: ->map(Post::fromRow(...))
     *
     * @template T
     * @param \Closure(array<string, mixed>): T $map
     * @return list<T>
     */
    public function map(\Closure $map): array
    {
        return array_map($map, $this->get());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        return $this->limit(1)->get()[0] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int|string $id, string $key = 'id'): ?array
    {
        return $this->where($key, $id)->first();
    }

    /** One column of the first row. */
    public function value(string $column): mixed
    {
        $row = $this->select($column)->first();

        return $row === null ? null : reset($row);
    }

    /**
     * The values of one column, keyed by another when $key is given. Replaces the select
     * list: to order or filter by a select alias (COUNT(*) AS n), use get() and Rows::pluck().
     *
     * @return array<array-key, mixed>
     */
    public function pluck(string $column, ?string $key = null): array
    {
        $rows = $this->select(...($key === null ? [$column] : [$column, $key]))->get();
        $name = self::outputName($column);

        if ($key === null) {
            return array_map(static fn (array $row): mixed => $row[$name] ?? null, $rows);
        }

        $keyName = self::outputName($key);
        $values = [];

        foreach ($rows as $row) {
            $index = $row[$keyName] ?? null;
            $values[is_int($index) || is_string($index) ? $index : (is_scalar($index) ? (string) $index : '')] = $row[$name] ?? null;
        }

        return $values;
    }

    public function count(string $column = '*'): int
    {
        return Cast::int($this->aggregate('COUNT', $column));
    }

    public function exists(): bool
    {
        $sql = 'SELECT CASE WHEN EXISTS (' . $this->toSql() . ') THEN 1 ELSE 0 END';

        return Cast::int($this->connection->scalar($sql, $this->bindings())) === 1;
    }

    public function max(string $column): mixed
    {
        return $this->aggregate('MAX', $column);
    }

    public function min(string $column): mixed
    {
        return $this->aggregate('MIN', $column);
    }

    public function sum(string $column): int|float
    {
        $sum = $this->aggregate('SUM', $column);

        return is_int($sum) || is_float($sum) ? $sum : (is_numeric($sum) ? $sum + 0 : 0);
    }

    /**
     * @return Page<array<string, mixed>>
     */
    public function paginate(int $perPage = 20, int $page = 1): Page
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);
        $total = $this->count();

        return new Page($this->forPage($page, $perPage)->get(), $total, $perPage, $page);
    }

    // ---------------------------------------------------------------- writing

    /**
     * Insert one row, or several rows in one statement.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $rows
     * @return int The number of rows inserted.
     */
    public function insert(array $rows): int
    {
        [$sql, $bindings] = $this->compileInsert(self::rows($rows));

        return $this->connection->execute($sql, $bindings);
    }

    /**
     * @param array<string, mixed> $row
     */
    public function insertGetId(array $row, string $key = 'id'): int|string
    {
        [$sql, $bindings] = $this->compileInsert([$row]);

        return $this->connection->insertGetId($sql, $bindings, $key);
    }

    /**
     * Insert rows; where a row with the same $uniqueBy values exists, update its $update
     * columns instead (all other given columns when $update is null). $uniqueBy must be a
     * primary key or unique index.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $rows
     * @param list<string> $uniqueBy
     * @param list<string>|null $update
     */
    public function upsert(array $rows, array $uniqueBy, ?array $update = null): int
    {
        $rows = self::rows($rows);
        [$sql, $bindings] = $this->compileInsert($rows);
        $update ??= array_values(array_diff(array_keys($rows[0]), $uniqueBy));

        return $this->connection->execute($sql . $this->connection->dialect->upsert($uniqueBy, $update), $bindings);
    }

    /**
     * @param array<string, mixed> $values
     */
    public function update(array $values): int
    {
        if ($values === []) {
            return 0;
        }

        $this->guardWholeTable('update');
        $dialect = $this->connection->dialect;
        $sets = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            if ($value instanceof Raw) {
                $sets[] = $dialect->quote($column) . ' = ' . $value->sql;
                $bindings = [...$bindings, ...$value->bindings];
                continue;
            }

            $sets[] = $dialect->quote($column) . ' = ?';
            $bindings[] = $value;
        }

        [$where, $whereBindings] = $this->compileWheres();
        $sql = 'UPDATE ' . $dialect->quote($this->table) . ' SET ' . implode(', ', $sets) . $where;

        return $this->connection->execute($sql, [...$bindings, ...$whereBindings]);
    }

    /**
     * @param array<string, mixed> $extra Other columns to set at the same time.
     */
    public function increment(string $column, int|float $amount = 1, array $extra = []): int
    {
        $quoted = $this->connection->dialect->quote($column);

        return $this->update([$column => new Raw($quoted . ' + ?', [$amount]), ...$extra]);
    }

    /**
     * @param array<string, mixed> $extra
     */
    public function decrement(string $column, int|float $amount = 1, array $extra = []): int
    {
        return $this->increment($column, -$amount, $extra);
    }

    public function delete(): int
    {
        $this->guardWholeTable('delete');
        [$where, $bindings] = $this->compileWheres();

        return $this->connection->execute('DELETE FROM ' . $this->connection->dialect->quote($this->table) . $where, $bindings);
    }

    // ---------------------------------------------------------------- SQL

    /** The SELECT this query runs, with ? for every value. */
    public function toSql(): string
    {
        $dialect = $this->connection->dialect;
        $columns = $this->columns === []
            ? '*'
            : implode(', ', array_map(static fn (string|Raw $c): string => $c instanceof Raw ? $c->sql : $dialect->quote($c), $this->columns));

        $sql = 'SELECT ' . ($this->distinct ? 'DISTINCT ' : '') . $columns . ' FROM ' . $dialect->quote($this->table);

        foreach ($this->joins as $join) {
            $sql .= ' ' . $join['sql'];
        }

        $sql .= $this->compileWheres()[0];
        $sql .= $this->groups !== [] ? ' GROUP BY ' . implode(', ', $this->groups) : '';
        $sql .= $this->havings !== [] ? ' HAVING ' . implode(' AND ', array_column($this->havings, 'sql')) : '';
        $sql .= $this->orders !== [] ? ' ORDER BY ' . implode(', ', $this->orders) : '';

        return $sql . $dialect->limit($this->limit, $this->offset);
    }

    /**
     * The values for the ? placeholders of toSql(), in order.
     *
     * @return list<mixed>
     */
    public function bindings(): array
    {
        $bindings = [];

        foreach ($this->columns as $column) {
            if ($column instanceof Raw) {
                $bindings = [...$bindings, ...$column->bindings];
            }
        }

        foreach ($this->joins as $join) {
            $bindings = [...$bindings, ...$join['bindings']];
        }

        $bindings = [...$bindings, ...$this->compileWheres()[1]];

        foreach ($this->havings as $having) {
            $bindings = [...$bindings, ...$having['bindings']];
        }

        return $bindings;
    }

    private function aggregate(string $function, string $column): mixed
    {
        $dialect = $this->connection->dialect;

        // Grouped, distinct or limited queries are measured as a whole, from a subquery.
        if ($this->groups !== [] || $this->distinct || $this->limit !== null || $this->offset !== null) {
            $outer = $function . '(' . ($column === '*' ? '*' : $dialect->quote(self::outputName($column))) . ')';
            $sql = 'SELECT ' . $outer . ' FROM (' . $this->toSql() . ') ' . $dialect->quote('kalyx_sub');

            return $this->connection->scalar($sql, $this->bindings());
        }

        $expression = $function . '(' . ($column === '*' ? '*' : $dialect->quote($column)) . ')';

        $query = clone $this;
        $query->columns = [new Raw($expression . ' AS ' . $this->connection->dialect->quote('aggregate'))];
        $query->orders = [];

        return $this->connection->scalar($query->toSql(), $query->bindings());
    }

    private function addWhere(string $boolean, string|\Closure $column, mixed $operator, mixed $value, int $arguments): self
    {
        /** @var 'AND'|'OR' $boolean */
        if ($column instanceof \Closure) {
            $group = $column(new self($this->connection, $this->table));

            if (!$group instanceof self) {
                throw new \InvalidArgumentException('A where group must return the query it was given.');
            }

            [$sql, $bindings] = $group->compileWheres(false);

            return $sql === '' ? $this : $this->pushWhere($boolean, '(' . $sql . ')', $bindings);
        }

        if ($arguments === 2) {
            [$operator, $value] = ['=', $operator];
        }

        if (!is_string($operator)) {
            throw new \InvalidArgumentException('The operator of a where must be a string, like "=" or ">".');
        }

        $operator = self::operator($operator);
        $quoted = $this->connection->dialect->quote($column);

        if ($value === null && in_array($operator, ['=', '!=', '<>'], true)) {
            return $this->pushWhere($boolean, $quoted . ($operator === '=' ? ' IS NULL' : ' IS NOT NULL'), []);
        }

        if ($value instanceof Raw) {
            return $this->pushWhere($boolean, $quoted . ' ' . $operator . ' ' . $value->sql, $value->bindings);
        }

        return $this->pushWhere($boolean, $quoted . ' ' . $operator . ' ?', [$value]);
    }

    /**
     * @param array<mixed>|Query $values
     */
    private function in(string $column, array|Query $values, bool $not): self
    {
        $quoted = $this->connection->dialect->quote($column);

        if ($values instanceof self) {
            return $this->pushWhere('AND', $quoted . ($not ? ' NOT IN (' : ' IN (') . $values->toSql() . ')', $values->bindings());
        }

        if ($values === []) {
            // IN () is not valid SQL: nothing is in an empty list, everything is outside it.
            return $this->pushWhere('AND', $not ? '1 = 1' : '1 = 0', []);
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));

        return $this->pushWhere('AND', $quoted . ($not ? ' NOT IN (' : ' IN (') . $placeholders . ')', array_values($values));
    }

    /**
     * @param 'AND'|'OR' $boolean
     * @param list<mixed> $bindings
     */
    private function pushWhere(string $boolean, string $sql, array $bindings): self
    {
        $query = clone $this;
        $query->wheres[] = ['boolean' => $boolean, 'sql' => $sql, 'bindings' => $bindings];

        return $query;
    }

    /**
     * @return array{0: string, 1: list<mixed>}
     */
    private function compileWheres(bool $keyword = true): array
    {
        if ($this->wheres === []) {
            return ['', []];
        }

        $sql = '';
        $bindings = [];

        foreach ($this->wheres as $position => $where) {
            $sql .= ($position === 0 ? '' : ' ' . $where['boolean'] . ' ') . $where['sql'];
            $bindings = [...$bindings, ...$where['bindings']];
        }

        return [($keyword ? ' WHERE ' : '') . $sql, $bindings];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{0: string, 1: list<mixed>}
     */
    private function compileInsert(array $rows): array
    {
        $dialect = $this->connection->dialect;
        $columns = array_keys($rows[0]);
        $bindings = [];
        $values = [];

        foreach ($rows as $row) {
            if (array_keys($row) !== $columns) {
                throw new \InvalidArgumentException('Every inserted row needs the same columns in the same order.');
            }

            $placeholders = [];

            foreach ($row as $value) {
                if ($value instanceof Raw) {
                    $placeholders[] = $value->sql;
                    $bindings = [...$bindings, ...$value->bindings];
                    continue;
                }

                $placeholders[] = '?';
                $bindings[] = $value;
            }

            $values[] = '(' . implode(', ', $placeholders) . ')';
        }

        $sql = 'INSERT INTO ' . $dialect->quote($this->table) . ' (' . $dialect->quoteList(array_map(strval(...), $columns)) . ') VALUES ' . implode(', ', $values);

        return [$sql, $bindings];
    }

    private function guardWholeTable(string $action): void
    {
        if ($this->joins !== []) {
            throw new \LogicException(sprintf('%s with a join is not supported: use a whereIn subquery.', ucfirst($action)));
        }

        if ($this->wheres === [] && !$this->everyRow) {
            throw new \LogicException(sprintf(
                'Refusing to %s every row of "%s": add a where, or call ->everyRow() if that is the intent.',
                $action,
                $this->table,
            ));
        }
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $rows
     * @return non-empty-list<array<string, mixed>>
     */
    private static function rows(array $rows): array
    {
        if ($rows === []) {
            throw new \InvalidArgumentException('Nothing to insert.');
        }

        /** @var non-empty-list<array<string, mixed>> */
        return array_is_list($rows) ? $rows : [$rows];
    }

    private static function operator(string $operator): string
    {
        $operator = strtolower(trim($operator));

        if (!in_array($operator, self::OPERATORS, true)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a supported operator: use one of %s.', $operator, implode(' ', self::OPERATORS)));
        }

        return strtoupper($operator);
    }

    /** "posts.title as heading" is returned as "heading", "posts.title" as "title". */
    private static function outputName(string $column): string
    {
        if (preg_match('/\s+as\s+(.+)$/i', $column, $match) === 1) {
            return trim($match[1]);
        }

        $position = strrpos($column, '.');

        return $position === false ? $column : substr($column, $position + 1);
    }
}
