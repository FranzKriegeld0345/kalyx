<?php

declare(strict_types=1);

namespace Kalyx\Console;

/**
 * The registered commands. Packages add theirs in a service provider, the application in
 * paths/console.php:
 *
 *     return static function (Commands $commands): void {
 *         $commands->add(SendNotifications::class);
 *     };
 */
final class Commands
{
    /** @var array<string, CommandDefinition> */
    private array $commands = [];

    /**
     * @param class-string ...$classes
     */
    public function add(string ...$classes): void
    {
        foreach ($classes as $class) {
            $definition = CommandDefinition::fromClass($class);

            if (isset($this->commands[$definition->name]) && $this->commands[$definition->name]->class !== $class) {
                throw new \LogicException(sprintf(
                    'The command name "%s" is used by both %s and %s.',
                    $definition->name,
                    $this->commands[$definition->name]->class,
                    $class,
                ));
            }

            $this->commands[$definition->name] = $definition;
        }
    }

    /**
     * @return list<CommandDefinition>
     */
    public function all(): array
    {
        $commands = array_values($this->commands);
        usort($commands, static fn (CommandDefinition $a, CommandDefinition $b): int => $a->name <=> $b->name);

        return $commands;
    }

    public function find(string $name): ?CommandDefinition
    {
        return $this->commands[$name] ?? null;
    }
}
