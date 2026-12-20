<?php

declare(strict_types=1);

namespace Kalyx\Console;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Core\Support\Source;

/**
 * A command as read from its class: name, description, arguments, options and where it is defined.
 */
final readonly class CommandDefinition
{
    /**
     * @param class-string $class
     * @param list<string> $aliases
     * @param list<Parameter> $parameters
     */
    public function __construct(
        public string $name,
        public string $description,
        public string $class,
        public array $aliases,
        public bool $hidden,
        public array $parameters,
        public ?Source $source,
    ) {
    }

    /**
     * @param class-string $class
     */
    public static function fromClass(string $class): self
    {
        $reflection = new \ReflectionClass($class);
        $attribute = ($reflection->getAttributes(Command::class)[0] ?? null)?->newInstance()
            ?? throw new \InvalidArgumentException(sprintf('%s has no #[Command] attribute.', $class));

        if (!$reflection->hasMethod('__invoke')) {
            throw new \InvalidArgumentException(sprintf('Command %s needs an __invoke() method.', $class));
        }

        $invoke = $reflection->getMethod('__invoke');
        $parameters = [];

        foreach ($invoke->getParameters() as $parameter) {
            $described = self::describe($class, $parameter);

            if ($described !== null) {
                $parameters[] = $described;
            }
        }

        return new self(
            $attribute->name,
            $attribute->description,
            $class,
            $attribute->aliases,
            $attribute->hidden,
            $parameters,
            Source::ofMethod($invoke),
        );
    }

    /**
     * @return array{name: string, description: string, class: class-string, aliases: list<string>, parameters: list<array<string, mixed>>, source: array{file: string, line: int}|null}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'class' => $this->class,
            'aliases' => $this->aliases,
            'parameters' => array_map(static fn (Parameter $p): array => $p->toArray(), $this->parameters),
            'source' => $this->source?->toArray(),
        ];
    }

    /**
     * A parameter that the user types, or null when it is injected.
     */
    private static function describe(string $class, \ReflectionParameter $parameter): ?Parameter
    {
        $type = $parameter->getType();

        if (!$type instanceof \ReflectionNamedType) {
            throw new \InvalidArgumentException(sprintf('%s::__invoke(): $%s needs a single type.', $class, $parameter->getName()));
        }

        if (!$type->isBuiltin()) {
            return null;
        }

        $kind = $type->getName();

        if (!in_array($kind, ['string', 'int', 'float', 'bool', 'array'], true)) {
            throw new \InvalidArgumentException(sprintf('%s::__invoke(): $%s cannot be %s.', $class, $parameter->getName(), $kind));
        }

        $argument = ($parameter->getAttributes(Argument::class)[0] ?? null)?->newInstance();
        $option = ($parameter->getAttributes(Option::class)[0] ?? null)?->newInstance();
        $hasDefault = $parameter->isDefaultValueAvailable();
        $default = $hasDefault ? $parameter->getDefaultValue() : null;
        $isOption = $option !== null || ($hasDefault && $argument === null) || $kind === 'bool';

        if ($kind === 'bool' && $default !== false) {
            throw new \InvalidArgumentException(sprintf('%s::__invoke(): flag $%s must default to false.', $class, $parameter->getName()));
        }

        return new Parameter(
            $parameter->getName(),
            self::kebab($parameter->getName()),
            $isOption,
            $kind,
            !$hasDefault,
            $default,
            $option->description ?? $argument->description ?? '',
            $option?->shortcut,
        );
    }

    private static function kebab(string $name): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
    }
}
