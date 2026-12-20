<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Files;
use Kalyx\Core\Paths;

#[Command('cache:clear', 'Empty runtime/cache: routes, config, compiled templates and fragments')]
final readonly class CacheClearCommand
{
    public function __construct(private Paths $paths)
    {
    }

    public function __invoke(Output $output): void
    {
        $output->success(sprintf('%d cached file(s) removed.', Files::emptyDirectory($this->paths->cache())));
    }
}
