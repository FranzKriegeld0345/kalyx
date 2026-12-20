<?php

declare(strict_types=1);

namespace Kalyx\Db\Migrations;

use Kalyx\Db\Cast;
use Kalyx\Db\Connection;
use Kalyx\Db\Schema\Blueprint;
use Kalyx\Db\Schema\Schema;

/**
 * Runs the files in schema/changes in name order and records them in the
 * kalyx_migrations table. Every `migrate` is one batch; `rollback` undoes the last batch.
 *
 * On PostgreSQL and SQLite each migration runs in a transaction, so a failing one leaves
 * nothing half done. MySQL commits table changes at once: there a failing migration can
 * leave part of its work behind, so keep MySQL migrations small.
 */
final readonly class Migrator
{
    public const string TABLE = 'kalyx_migrations';

    /** 2026_12_21_120000_create_posts */
    public const string NAME_PATTERN = '/^\d{4}_\d{2}_\d{2}_\d{6}_[a-z0-9_]+$/';

    public function __construct(
        private Connection $connection,
        private string $directory,
    ) {
    }

    /**
     * Run every migration that has not run yet.
     *
     * @return list<string> The migrations run.
     */
    public function migrate(): array
    {
        $this->prepare();
        $pending = $this->pending();

        if ($pending === []) {
            return [];
        }

        $batch = Cast::int($this->connection->table(self::TABLE)->max('batch')) + 1;

        foreach ($pending as $name) {
            $migration = $this->load($name);
            $this->inTransaction(function (Connection $connection) use ($migration, $name, $batch): void {
                $migration->up(new Schema($connection));
                $connection->table(self::TABLE)->insert([
                    'name' => $name,
                    'batch' => $batch,
                    'ran_at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
                ]);
            });
        }

        return $pending;
    }

    /**
     * Undo the last $batches batches, newest migration first.
     *
     * @return list<string> The migrations undone.
     */
    public function rollback(int $batches = 1): array
    {
        $this->prepare();
        $last = Cast::int($this->connection->table(self::TABLE)->max('batch'));

        if ($last === 0) {
            return [];
        }

        $names = array_map(
            Cast::string(...),
            $this->connection->table(self::TABLE)
                ->where('batch', '>', $last - max(1, $batches))
                ->orderByDesc('batch')
                ->orderByDesc('name')
                ->pluck('name'),
        );
        $names = array_values($names);

        foreach ($names as $name) {
            $migration = $this->load($name);
            $this->inTransaction(function (Connection $connection) use ($migration, $name): void {
                $migration->down(new Schema($connection));
                $connection->table(self::TABLE)->where('name', $name)->delete();
            });
        }

        return $names;
    }

    /**
     * Every migration with its batch (null when it has not run), plus migrations that ran
     * but whose file is gone.
     *
     * @return list<array{name: string, batch: int|null, ran_at: string|null, missing: bool}>
     */
    public function status(): array
    {
        $ran = $this->ran();
        $status = [];

        foreach (array_keys($this->files()) as $name) {
            $status[$name] = ['name' => $name, 'batch' => $ran[$name]['batch'] ?? null, 'ran_at' => $ran[$name]['ran_at'] ?? null, 'missing' => false];
        }

        foreach ($ran as $name => $row) {
            $status[$name] ??= ['name' => $name, 'batch' => $row['batch'], 'ran_at' => $row['ran_at'], 'missing' => true];
        }

        ksort($status);

        return array_values($status);
    }

    /**
     * @return list<string>
     */
    public function pending(): array
    {
        return array_values(array_diff(array_keys($this->files()), array_keys($this->ran())));
    }

    /**
     * Migration files by name, in order.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        $files = [];

        foreach (glob($this->directory . '/*.php') ?: [] as $file) {
            $name = basename($file, '.php');

            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                throw new \UnexpectedValueException(sprintf(
                    '%s is not a valid migration name: use YYYY_MM_DD_HHMMSS_what_it_does.php (kalyx make:migration writes one).',
                    basename($file),
                ));
            }

            $files[$name] = $file;
        }

        ksort($files, SORT_STRING);

        return $files;
    }

    /** Create the kalyx_migrations table when it does not exist. */
    public function prepare(): void
    {
        $schema = new Schema($this->connection);

        if ($schema->hasTable(self::TABLE)) {
            return;
        }

        $schema->create(self::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->integer('batch')->index();
            $table->dateTime('ran_at');
        });
    }

    /**
     * @return array<string, array{batch: int, ran_at: string|null}>
     */
    private function ran(): array
    {
        if (!new Schema($this->connection)->hasTable(self::TABLE)) {
            return [];
        }

        $ran = [];

        foreach ($this->connection->table(self::TABLE)->orderBy('name')->get() as $row) {
            $name = is_scalar($row['name'] ?? null) ? (string) $row['name'] : '';
            $ran[$name] = [
                'batch' => is_numeric($row['batch'] ?? null) ? (int) $row['batch'] : 0,
                'ran_at' => is_scalar($row['ran_at'] ?? null) ? (string) $row['ran_at'] : null,
            ];
        }

        return $ran;
    }

    private function load(string $name): Migration
    {
        $file = $this->files()[$name] ?? throw new \UnexpectedValueException(sprintf('The file of migration %s is missing.', $name));
        $migration = (static fn (string $file): mixed => require $file)($file);

        if (!$migration instanceof Migration) {
            throw new \UnexpectedValueException(sprintf('%s must return an object that extends %s.', basename($file), Migration::class));
        }

        return $migration;
    }

    /**
     * @param \Closure(Connection): void $work
     */
    private function inTransaction(\Closure $work): void
    {
        $this->connection->dialect->transactionalDdl()
            ? $this->connection->transaction($work)
            : $work($this->connection);
    }
}
