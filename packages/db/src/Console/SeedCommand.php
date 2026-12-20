<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Db\Migrations\Seeder;

#[Command('db:seed', 'Run the seeds in schema/seeds')]
final readonly class SeedCommand
{
    public function __construct(
        private Seeder $seeder,
        private Production $production,
    ) {
    }

    public function __invoke(
        Output $output,
        #[Option('Run only this seed (file name without .php)')] string $only = '',
        #[Option('Run even when debug is off')] bool $force = false,
    ): void {
        $this->production->confirm($force, 'seed the database');
        $names = $this->seeder->run($only === '' ? null : $only);

        if ($names === []) {
            $output->info('There are no seeds in schema/seeds.');
        }

        foreach ($names as $name) {
            $output->line('Seeded: ' . $name);
        }
    }
}
