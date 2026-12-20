<?php

declare(strict_types=1);

namespace Kalyx\Console\Attribute;

/** A positional argument. Also makes a parameter with a default an optional argument. */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final readonly class Argument
{
    public function __construct(public string $description = '')
    {
    }
}
