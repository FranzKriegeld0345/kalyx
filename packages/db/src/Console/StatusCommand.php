<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Commands\AboutCommand;
use Kalyx\Console\Output;
use Kalyx\Db\Migrations\Migrator;

#[Command('migrate:status', 'Which migrations have run, and in which batch')]
final readonly class StatusCommand
{
    public function __construct(private Migrator $migrator)
    {
    }

    public function __invoke(Output $output, #[Option('Print JSON for tools')] bool $json = false): void
    {
        $status = $this->migrator->status();

        if ($json) {
            $output->json(['schema' => AboutCommand::SCHEMA, 'migrations' => $status]);

            return;
        }

        if ($status === []) {
            $output->info('There are no migrations in schema/changes yet. Create one with make:migration.');

            return;
        }

        $output->table(['Migration', 'Batch', 'Ran at (UTC)'], array_map(
            static fn (array $row): array => [
                $row['name'] . ($row['missing'] ? '  (file missing)' : ''),
                $row['batch'] ?? 'pending',
                $row['ran_at'] ?? '',
            ],
            $status,
        ));
    }
}
