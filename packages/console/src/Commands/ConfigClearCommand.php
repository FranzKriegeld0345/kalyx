<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Output;
use Kalyx\Core\Paths;

#[Command('config:clear', 'Remove the configuration cache')]
final readonly class ConfigClearCommand
{
    public function __construct(private Paths $paths)
    {
    }

    public function __invoke(Output $output): void
    {
        $file = $this->paths->cache('config.php');
        $output->info(is_file($file) && unlink($file) ? 'Configuration cache removed.' : 'There was no configuration cache.');
    }
}
