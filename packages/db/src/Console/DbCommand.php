<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Commands\AboutCommand;
use Kalyx\Console\Output;
use Kalyx\Db\Database;

#[Command('db', 'The database connection (without the password) and its tables')]
final readonly class DbCommand
{
    public function __construct(private Database $database)
    {
    }

    public function __invoke(
        Output $output,
        #[Option('Another connection than the default')] string $connection = '',
        #[Option('Print JSON for tools')] bool $json = false,
    ): void {
        $name = $connection === '' ? null : $connection;
        $settings = $this->database->describe($name);
        $tables = [];

        foreach ($this->database->schema($name)->tables() as $table) {
            $tables[] = ['name' => $table, 'rows' => $this->database->connection($name)->table($table)->count()];
        }

        if ($json) {
            $output->json(['schema' => AboutCommand::SCHEMA, 'connection' => $settings, 'tables' => $tables]);

            return;
        }

        $rows = [];

        foreach ($settings as $key => $value) {
            $rows[] = [$key, is_scalar($value) ? (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value) : get_debug_type($value)];
        }

        $output->table(['Setting', 'Value'], $rows);
        $output->table(['Table', 'Rows'], array_map(static fn (array $t): array => [$t['name'], $t['rows']], $tables));
    }
}
