<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;
use Kalyx\Db\Migrations\Migrator;

#[Command('migrate:rollback', 'Undo the last batch of migrations')]
final readonly class RollbackCommand
{
    public function __construct(
        private Migrator $migrator,
        private Production $production,
    ) {
    }

    public function __invoke(
        Output $output,
        #[Option('How many batches to undo')] int $steps = 1,
        #[Option('Run even when debug is off')] bool $force = false,
    ): void {
        if ($steps < 1) {
            throw new CommandFailed('--steps must be at least 1.');
        }

        $this->production->confirm($force, 'undo migrations');
        $names = $this->migrator->rollback($steps);

        if ($names === []) {
            $output->info('Nothing to roll back.');
        }

        foreach ($names as $name) {
            $output->line('Rolled back: ' . $name);
        }
    }
}
