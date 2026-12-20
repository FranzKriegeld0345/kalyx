<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests\Fixtures\Commands;

use Kalyx\Console\Attribute\Command;

// Classes that must be refused when registered.

final readonly class NoAttributeCommand
{
    public function __invoke(): void
    {
    }
}

#[Command('no-invoke')]
final readonly class NoInvokeCommand
{
}

#[Command('greet')]
final readonly class DuplicateGreetCommand
{
    public function __invoke(): void
    {
    }
}

#[Command('bad-flag')]
final readonly class TrueFlagCommand
{
    public function __invoke(bool $enabled = true): void
    {
    }
}
