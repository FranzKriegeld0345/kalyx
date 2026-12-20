<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Generator;
use Kalyx\Core\Paths;

#[Command('make:layer', 'Create a middleware in src/Layers')]
final readonly class MakeLayerCommand
{
    public function __construct(
        private Paths $paths,
        private Generator $generator,
    ) {
    }

    public function __invoke(
        Output $output,
        #[Argument('Class name, e.g. RequireLogin')] string $name,
        #[Option('Overwrite an existing file')] bool $force = false,
    ): void {
        [$sub, $class] = $this->generator->className($name);

        $file = $this->generator->file('layer', $this->paths->layers(Generator::classFile($sub, $class)), [
            'namespace' => $this->generator->rootNamespace() . '\\Layers' . $sub,
            'class' => $class,
        ], $force);

        $output->success(sprintf('Created %s. Use it on a route with middleware: [%s::class].', $file, $class));
    }
}
