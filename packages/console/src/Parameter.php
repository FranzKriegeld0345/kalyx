<?php

declare(strict_types=1);

namespace Kalyx\Console;

/**
 * One argument or option of a command, read from an __invoke() parameter.
 */
final readonly class Parameter
{
    /**
     * @param 'string'|'int'|'float'|'bool'|'array' $type
     */
    public function __construct(
        public string $parameter,
        public string $name,
        public bool $isOption,
        public string $type,
        public bool $required,
        public mixed $default,
        public string $description,
        public ?string $shortcut,
    ) {
    }

    /**
     * Convert a raw input value to the parameter's type.
     *
     * @throws CommandFailed when the value cannot be converted
     */
    public function convert(mixed $value): mixed
    {
        if ($value === null) {
            return $this->default;
        }

        $label = $this->isOption ? '--' . $this->name : '<' . $this->name . '>';

        return match ($this->type) {
            'int' => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? (int) filter_var($value, FILTER_VALIDATE_INT)
                : throw new CommandFailed(sprintf('%s must be a whole number, "%s" given.', $label, self::text($value))),
            'float' => is_numeric($value)
                ? (float) $value
                : throw new CommandFailed(sprintf('%s must be a number, "%s" given.', $label, self::text($value))),
            'bool' => (bool) $value,
            'array' => array_values(array_map(self::text(...), is_array($value) ? $value : [$value])),
            default => self::text($value),
        };
    }

    /**
     * @return array{name: string, kind: string, type: string, required: bool, default: mixed, description: string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'kind' => $this->isOption ? 'option' : 'argument',
            'type' => $this->type,
            'required' => $this->required,
            'default' => $this->default,
            'description' => $this->description,
        ];
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : get_debug_type($value);
    }
}
