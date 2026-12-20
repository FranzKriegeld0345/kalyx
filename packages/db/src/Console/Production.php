<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\CommandFailed;
use Kalyx\Core\Config\Config;

/**
 * Commands that change data ask for --force when debug is off, so nobody runs them on the
 * live site by accident. Deploy scripts pass --force.
 */
final readonly class Production
{
    public function __construct(private Config $config)
    {
    }

    public function confirm(bool $force, string $what): void
    {
        if (!$force && $this->config->get('app.debug') !== true) {
            throw new CommandFailed(sprintf('Debug is off, so this looks like the live site. Add --force to %s.', $what));
        }
    }
}
