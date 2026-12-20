<?php

declare(strict_types=1);

namespace Kalyx\Db;

use Kalyx\Db\Dialect\Dialect;
use Kalyx\Db\Query\Query;
use Kalyx\Db\Schema\Schema;

/**
 * One database connection. It connects on the first query, so services that are never
 * used cost nothing. Every statement is prepared; values always travel as bindings.
 */
final class Connection
{
    private ?\PDO $pdo = null;

    private int $depth = 0;

    /** @var list<array{sql: string, ms: float}> */
    private array $log = [];

    /**
     * @param \Closure(): \PDO $connect
     */
    public function __construct(
        public readonly string $name,
        public readonly Dialect $dialect,
        private readonly \Closure $connect,
        private readonly bool $logging = false,
    ) {
    }

    /** Start a query on a table. */
    public function table(string $table): Query
    {
        return new Query($this, $table);
    }

    public function schema(): Schema
    {
        return new Schema($this);
    }

    /** The PDO object, connecting first when needed. */
    public function pdo(): \PDO
    {
        if ($this->pdo === null) {
            try {
                $this->pdo = ($this->connect)();
            } catch (\PDOException $e) {
                // The driver's message is kept, the DSN and password are not.
                throw new QueryException('Cannot connect: ' . $e->getMessage(), '(connect)', $this->name, $e);
            }
        }

        return $this->pdo;
    }

    /**
     * @param list<mixed> $bindings
     * @return list<array<string, mixed>>
     */
    public function select(string $sql, array $bindings = []): array
    {
        return $this->run($sql, $bindings, static function (\PDOStatement $statement): array {
            /** @var list<array<string, mixed>> */
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        });
    }

    /**
     * @param list<mixed> $bindings
     * @return array<string, mixed>|null
     */
    public function selectOne(string $sql, array $bindings = []): ?array
    {
        return $this->select($sql, $bindings)[0] ?? null;
    }

    /**
     * The first column of the first row.
     *
     * @param list<mixed> $bindings
     */
    public function scalar(string $sql, array $bindings = []): mixed
    {
        $row = $this->selectOne($sql, $bindings);

        return $row === null ? null : reset($row);
    }

    /**
     * Run a statement that returns no rows.
     *
     * @param list<mixed> $bindings
     * @return int The number of rows changed.
     */
    public function execute(string $sql, array $bindings = []): int
    {
        return $this->run($sql, $bindings, static fn (\PDOStatement $statement): int => $statement->rowCount());
    }

    /**
     * Run an INSERT and return the new row's id.
     *
     * @param list<mixed> $bindings
     */
    public function insertGetId(string $sql, array $bindings, string $key = 'id'): int|string
    {
        $returning = $this->dialect->returning($key);

        $id = $returning !== ''
            ? $this->scalar($sql . $returning, $bindings)
            : $this->run($sql, $bindings, fn (): string|false => $this->pdo()->lastInsertId());

        return match (true) {
            is_int($id) => $id,
            is_string($id) && ctype_digit($id) && strlen($id) < 19 => (int) $id,
            is_string($id) => $id,
            default => throw new QueryException('The database returned no id.', $sql, $this->name),
        };
    }

    /**
     * Run $work in a transaction: committed when it returns, rolled back when it throws.
     * Nested calls use savepoints, so an inner failure can be caught without losing the
     * outer work.
     *
     * @template T
     * @param \Closure(Connection): T $work
     * @return T
     */
    public function transaction(\Closure $work): mixed
    {
        $savepoint = 'kalyx_' . $this->depth;
        $this->depth === 0 ? $this->pdo()->beginTransaction() : $this->pdo()->exec('SAVEPOINT ' . $savepoint);
        $this->depth++;

        try {
            $result = $work($this);
        } catch (\Throwable $e) {
            $this->depth--;

            // MySQL ends a transaction by itself on CREATE/ALTER TABLE; nothing is left to undo then.
            if ($this->pdo()->inTransaction()) {
                $this->depth === 0 ? $this->pdo()->rollBack() : $this->pdo()->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
            }

            throw $e;
        }

        $this->depth--;

        if ($this->pdo()->inTransaction()) {
            $this->depth === 0 ? $this->pdo()->commit() : $this->pdo()->exec('RELEASE SAVEPOINT ' . $savepoint);
        }

        return $result;
    }

    public function inTransaction(): bool
    {
        return $this->depth > 0;
    }

    /**
     * The statements run so far, when the connection was made with 'log' => true.
     *
     * @return list<array{sql: string, ms: float}>
     */
    public function queries(): array
    {
        return $this->log;
    }

    /** Close the connection; the next query opens a new one. */
    public function disconnect(): void
    {
        $this->pdo = null;
        $this->depth = 0;
    }

    /**
     * @template T
     * @param list<mixed> $bindings
     * @param \Closure(\PDOStatement): T $read
     * @return T
     */
    private function run(string $sql, array $bindings, \Closure $read): mixed
    {
        $started = hrtime(true);

        try {
            $statement = $this->pdo()->prepare($sql);

            $position = 0;

            foreach ($bindings as $value) {
                $value = $this->dialect->value($value);
                $statement->bindValue(++$position, $value, match (true) {
                    is_int($value) => \PDO::PARAM_INT,
                    is_bool($value) => \PDO::PARAM_BOOL,
                    $value === null => \PDO::PARAM_NULL,
                    default => \PDO::PARAM_STR,
                });
            }

            $statement->execute();
            $result = $read($statement);
        } catch (\PDOException $e) {
            throw new QueryException($e->getMessage(), $sql, $this->name, $e);
        }

        if ($this->logging) {
            $this->log[] = ['sql' => $sql, 'ms' => round((hrtime(true) - $started) / 1e6, 3)];
        }

        return $result;
    }
}
