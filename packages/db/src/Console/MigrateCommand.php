<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Db\Migrations\Migrator;

#[Command('migrate', 'Run the migrations in schema/changes that have not run yet')]
final readonly class MigrateCommand
{
    public function __construct(
        private Migrator $migrator,
        private Production $production,
    ) {
    }

    public function __invoke(Output $output, #[Option('Run even when debug is off')] bool $force = false): void
    {
        if ($this->migrator->pending() === []) {
            $output->info('Nothing to migrate.');

            return;
        }

        $this->production->confirm($force, 'change the database');

        foreach ($this->migrator->migrate() as $name) {
            $output->line('Migrated: ' . $name);
        }
    }
}
