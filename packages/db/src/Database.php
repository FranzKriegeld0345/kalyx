<?php

declare(strict_types=1);

namespace Kalyx\Db;

use Kalyx\Db\Dialect\Dialect;
use Kalyx\Db\Dialect\MySqlDialect;
use Kalyx\Db\Dialect\PostgresDialect;
use Kalyx\Db\Dialect\SqliteDialect;
use Kalyx\Db\Query\Query;
use Kalyx\Db\Schema\Schema;

/**
 * The named connections from settings/database.php:
 *
 *     return static fn (Env $env): array => [
 *         'default' => 'main',
 *         'connections' => [
 *             'main' => [
 *                 'driver' => 'mysql',            // mysql, mariadb, pgsql or sqlite
 *                 'host' => $env->get('DB_HOST', '127.0.0.1'),
 *                 'port' => $env->int('DB_PORT', 3306),
 *                 'database' => $env->require('DB_DATABASE'),
 *                 'username' => $env->require('DB_USERNAME'),
 *                 'password' => $env->get('DB_PASSWORD', ''),
 *             ],
 *             'local' => ['driver' => 'sqlite', 'database' => 'runtime/database.sqlite'],
 *         ],
 *     ];
 *
 * Optional keys: socket (MySQL), charset and collation (MySQL), schema (PostgreSQL),
 * sslmode (PostgreSQL), log (keep the run statements for debugging).
 */
final class Database
{
    public const array DRIVERS = ['mysql', 'mariadb', 'pgsql', 'sqlite'];

    /** @var array<string, Connection> */
    private array $connections = [];

    /**
     * @param array<mixed> $config The "database" settings.
     * @param string $root Project root, for relative SQLite paths.
     */
    public function __construct(
        private readonly array $config,
        private readonly string $root,
    ) {
    }

    public function connection(?string $name = null): Connection
    {
        $name ??= $this->defaultName();

        return $this->connections[$name] ??= $this->make($name, $this->settings($name));
    }

    /** Start a query on a table of the default connection. */
    public function table(string $table): Query
    {
        return $this->connection()->table($table);
    }

    public function schema(?string $connection = null): Schema
    {
        return $this->connection($connection)->schema();
    }

    /**
     * @template T
     * @param \Closure(Connection): T $work
     * @return T
     */
    public function transaction(\Closure $work): mixed
    {
        return $this->connection()->transaction($work);
    }

    /**
     * @param list<mixed> $bindings
     * @return list<array<string, mixed>>
     */
    public function select(string $sql, array $bindings = []): array
    {
        return $this->connection()->select($sql, $bindings);
    }

    /**
     * @param list<mixed> $bindings
     */
    public function execute(string $sql, array $bindings = []): int
    {
        return $this->connection()->execute($sql, $bindings);
    }

    public function defaultName(): string
    {
        $default = $this->config['default'] ?? null;

        if (!is_string($default) || $default === '') {
            throw new \UnexpectedValueException('Set database.default to the name of a connection in settings/database.php.');
        }

        return $default;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $connections = $this->config['connections'] ?? [];

        return is_array($connections) ? array_map(strval(...), array_keys($connections)) : [];
    }

    /**
     * The settings of a connection without its password, for `kalyx db`.
     *
     * @return array<string, mixed>
     */
    public function describe(?string $name = null): array
    {
        $name ??= $this->defaultName();
        $settings = $this->settings($name);
        unset($settings['password'], $settings['options']);

        return ['name' => $name, ...$settings];
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(string $name): array
    {
        $connections = $this->config['connections'] ?? null;
        $settings = is_array($connections) ? ($connections[$name] ?? null) : null;

        if (!is_array($settings)) {
            throw new \UnexpectedValueException(sprintf(
                'There is no database connection "%s". Add it to database.connections in settings/database.php.',
                $name,
            ));
        }

        $driver = $settings['driver'] ?? null;

        if (!in_array($driver, self::DRIVERS, true)) {
            throw new \UnexpectedValueException(sprintf(
                'database.connections.%s.driver must be one of: %s.',
                $name,
                implode(', ', self::DRIVERS),
            ));
        }

        /** @var array<string, mixed> $settings */
        return $settings;
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function make(string $name, array $settings): Connection
    {
        $driver = $settings['driver'] === 'mariadb' ? 'mysql' : Cast::string($settings['driver']);
        $text = static fn (string $key, string $default = ''): string => is_scalar($settings[$key] ?? null) ? (string) $settings[$key] : $default;

        $dialect = match ($driver) {
            'mysql' => new MySqlDialect($text('charset', 'utf8mb4'), $text('collation', 'utf8mb4_unicode_ci')),
            'pgsql' => new PostgresDialect(),
            default => new SqliteDialect(),
        };

        $connect = function () use ($driver, $settings, $text, $dialect): \PDO {
            $options = [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
                \PDO::ATTR_STRINGIFY_FETCHES => false,
            ];

            if (is_array($settings['options'] ?? null)) {
                $options = array_replace($options, $settings['options']);
            }

            $pdo = new \PDO($this->dsn($driver, $text), $driver === 'sqlite' ? null : $text('username'), $driver === 'sqlite' ? null : $text('password'), $options);
            $this->afterConnect($pdo, $driver, $text, $dialect);

            return $pdo;
        };

        return new Connection($name, $dialect, $connect, ($settings['log'] ?? false) === true);
    }

    /**
     * @param \Closure(string, string=): string $text
     */
    private function dsn(string $driver, \Closure $text): string
    {
        if ($driver === 'sqlite') {
            $file = $text('database', ':memory:');

            if ($file !== ':memory:' && !preg_match('~^([A-Za-z]:)?[\\\\/]~', $file)) {
                $file = $this->root . '/' . $file;
            }

            return 'sqlite:' . $file;
        }

        $parts = [];

        if ($driver === 'mysql' && $text('socket') !== '') {
            $parts['unix_socket'] = $text('socket');
        } else {
            $parts['host'] = $text('host', '127.0.0.1');
            $parts['port'] = $text('port', $driver === 'mysql' ? '3306' : '5432');
        }

        $parts['dbname'] = $text('database');

        if ($driver === 'mysql') {
            $parts['charset'] = $text('charset', 'utf8mb4');
        }

        if ($driver === 'pgsql' && $text('sslmode') !== '') {
            $parts['sslmode'] = $text('sslmode');
        }

        return $driver . ':' . implode(';', array_map(static fn (string $k, string $v): string => $k . '=' . $v, array_keys($parts), $parts));
    }

    /**
     * @param \Closure(string, string=): string $text
     */
    private function afterConnect(\PDO $pdo, string $driver, \Closure $text, Dialect $dialect): void
    {
        match ($driver) {
            'sqlite' => $pdo->exec('PRAGMA foreign_keys = ON'),
            'mysql' => $pdo->exec("SET NAMES '" . $text('charset', 'utf8mb4') . "' COLLATE '" . $text('collation', 'utf8mb4_unicode_ci') . "'"),
            'pgsql' => $text('schema') !== '' ? $pdo->exec('SET search_path TO ' . $dialect->quote($text('schema'))) : 0,
            default => 0,
        };
    }
}
