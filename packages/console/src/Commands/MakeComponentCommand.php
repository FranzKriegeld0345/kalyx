<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Generator;
use Kalyx\Core\Paths;

#[Command('make:component', 'Create a view component in screens/components')]
final readonly class MakeComponentCommand
{
    public function __construct(
        private Paths $paths,
        private Generator $generator,
    ) {
    }

    public function __invoke(
        Output $output,
        #[Argument('Component name, e.g. vod-card')] string $name,
        #[Option('Overwrite an existing file')] bool $force = false,
    ): void {
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $name) !== 1) {
            throw new CommandFailed(sprintf('"%s" is not a valid component name: use kebab-case, like vod-card.', $name));
        }

        $file = $this->generator->file('component', $this->paths->screens('components/' . $name . '.php'), ['name' => $name], $force);

        $output->success(sprintf('Created %s. Use it in a template: $this->component(\'%s\', [...]).', $file, $name));
    }
}
