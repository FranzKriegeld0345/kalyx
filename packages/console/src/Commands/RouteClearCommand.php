<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Output;
use Kalyx\Core\Paths;

#[Command('route:clear', 'Remove the route cache')]
final readonly class RouteClearCommand
{
    public function __construct(private Paths $paths)
    {
    }

    public function __invoke(Output $output): void
    {
        $file = $this->paths->cache('routes.php');
        $output->info(is_file($file) && unlink($file) ? 'Route cache removed.' : 'There was no route cache.');
    }
}
