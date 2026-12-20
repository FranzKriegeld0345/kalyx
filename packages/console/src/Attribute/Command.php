<?php

declare(strict_types=1);

namespace Kalyx\Console\Attribute;

/**
 * Marks a class as a console command. The class has an __invoke() method; its parameters
 * become the command's arguments and options:
 *
 *  - a parameter without a default value is a required argument (`kalyx greet Bence`),
 *  - a parameter with a default value is an option (`--times=3`), a bool one a flag (`--loud`),
 *  - an Output parameter, or any class, is injected (the container builds services).
 *
 * #[Argument] and #[Option] on a parameter add a description or change the default rule.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Command
{
    /**
     * @param list<string> $aliases
     */
    public function __construct(
        public string $name,
        public string $description = '',
        public array $aliases = [],
        public bool $hidden = false,
    ) {
    }
}
