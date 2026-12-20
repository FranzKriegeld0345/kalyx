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

#[Command('make:command', 'Create a console command in src/Commands')]
final readonly class MakeCommandCommand
{
    public function __construct(
        private Paths $paths,
        private Generator $generator,
    ) {
    }

    public function __invoke(
        Output $output,
        #[Argument('Class name, e.g. SendNotifications')] string $name,
        #[Option('Command name, e.g. vods:notify (default: from the class name)')] string $command = '',
        #[Option('One line about what it does')] string $description = '',
        #[Option('Overwrite an existing file')] bool $force = false,
    ): void {
        [$sub, $class] = $this->generator->className($name, 'Command');
        $command = $command !== '' ? $command : Generator::kebab($class, 'Command');

        if (preg_match('/^[a-z0-9][a-z0-9:-]*$/', $command) !== 1) {
            throw new CommandFailed(sprintf('"%s" is not a valid command name: use lowercase letters, digits, "-" and ":".', $command));
        }

        $file = $this->generator->file('command', $this->paths->commands(Generator::classFile($sub, $class)), [
            'namespace' => $this->generator->rootNamespace() . '\\Commands' . $sub,
            'class' => $class,
            'name' => $command,
            'description' => addcslashes($description, "'\\"),
        ], $force);

        $output->success(sprintf('Created %s. Register it in paths/console.php: $commands->add(%s::class);', $file, $class));
    }
}
