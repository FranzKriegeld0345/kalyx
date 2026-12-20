<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Files;
use Kalyx\Core\Config\Config;
use Kalyx\Core\Config\Env;
use Kalyx\Core\Paths;

#[Command('config:cache', 'Merge settings/*.php and .env into one file, so requests do not read .env')]
final readonly class ConfigCacheCommand
{
    public function __construct(
        private Paths $paths,
        private Env $env,
    ) {
    }

    public function __invoke(Output $output): void
    {
        // Always from settings/ and .env, never from an older cache.
        $config = Config::fromDirectory($this->paths->settings(), $this->env);
        Files::write($this->paths->cache('config.php'), $config->export());

        $output->success('Configuration cached. Run config:cache again after changing .env or settings/.');
    }
}
