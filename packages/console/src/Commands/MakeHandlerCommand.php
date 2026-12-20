<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Generator;
use Kalyx\Core\Paths;

#[Command('make:handler', 'Create a request handler in src/Handlers')]
final readonly class MakeHandlerCommand
{
    public function __construct(
        private Paths $paths,
        private Generator $generator,
    ) {
    }

    public function __invoke(
        Output $output,
        #[Argument('Class name, e.g. VodHandler or Admin/VodHandler')] string $name,
        #[Option('Overwrite an existing file')] bool $force = false,
    ): void {
        [$sub, $class] = $this->generator->className($name, 'Handler');
        $base = Generator::kebab($class, 'Handler');

        $file = $this->generator->file('handler', $this->paths->handlers(Generator::classFile($sub, $class)), [
            'namespace' => $this->generator->rootNamespace() . '\\Handlers' . $sub,
            'class' => $class,
            'path' => '/' . $base,
            'route' => $base,
        ], $force);

        $output->success(sprintf('Created %s. Add it to paths/web.php: $routes->handlers(%s::class);', $file, $class));
    }
}
