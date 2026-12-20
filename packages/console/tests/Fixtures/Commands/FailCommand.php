<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests\Fixtures\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\CommandFailed;

#[Command('fail', 'Always fails')]
final readonly class FailCommand
{
    public function __invoke(): void
    {
        throw new CommandFailed('Nothing to do for <b>you</b>.');
    }
}
