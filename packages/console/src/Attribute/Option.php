<?php

declare(strict_types=1);

namespace Kalyx\Console\Attribute;

/** A named option (`--name=value`), or a flag for bool parameters (`--force`). */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final readonly class Option
{
    public function __construct(
        public string $description = '',
        public ?string $shortcut = null,
    ) {
    }
}
