<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Core\Paths;

#[Command('paths', 'Where every folder of the application is')]
final readonly class PathsCommand
{
    public function __construct(private Paths $paths)
    {
    }

    public function __invoke(Output $output, #[Option('Print JSON for tools')] bool $json = false): void
    {
        if ($json) {
            $output->json(['schema' => AboutCommand::SCHEMA, 'root' => $this->paths->root(), 'paths' => $this->paths->all()]);

            return;
        }

        $rows = [];

        foreach ($this->paths->all() as $role => $path) {
            $rows[] = [$role, $path, is_dir($path) ? '' : 'missing'];
        }

        $output->table(['Role', 'Path', ''], $rows);
    }
}
