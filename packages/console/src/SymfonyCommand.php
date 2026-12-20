<?php

declare(strict_types=1);

namespace Kalyx\Console;

use Kalyx\Core\Container\Container;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Runs a Kalyx command inside symfony/console. Internal: commands never see Symfony.
 *
 * @internal
 */
final class SymfonyCommand extends Command
{
    public function __construct(
        private readonly CommandDefinition $definition,
        private readonly Container $container,
    ) {
        parent::__construct($definition->name);
    }

    protected function configure(): void
    {
        $this->setDescription($this->definition->description);
        $this->setAliases($this->definition->aliases);
        $this->setHidden($this->definition->hidden);

        foreach ($this->definition->parameters as $parameter) {
            if ($parameter->isOption) {
                $mode = match (true) {
                    $parameter->type === 'bool' => InputOption::VALUE_NONE,
                    $parameter->type === 'array' => InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                    default => InputOption::VALUE_REQUIRED,
                };
                $default = $parameter->type === 'bool' || $parameter->default === null || is_array($parameter->default) && $parameter->default === []
                    ? null
                    : self::inputDefault($parameter->default);

                $this->addOption($parameter->name, $parameter->shortcut, $mode, $parameter->description, $default);
                continue;
            }

            $mode = ($parameter->required ? InputArgument::REQUIRED : InputArgument::OPTIONAL)
                | ($parameter->type === 'array' ? InputArgument::IS_ARRAY : 0);

            $this->addArgument(
                $parameter->name,
                $mode,
                $parameter->description,
                $parameter->required ? null : self::inputDefault($parameter->default),
            );
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $out = new Output(new SymfonyStyle($input, $output));

        try {
            $named = [];

            foreach ($this->definition->parameters as $parameter) {
                $raw = $parameter->isOption ? $input->getOption($parameter->name) : $input->getArgument($parameter->name);
                $named[$parameter->parameter] = $parameter->convert($raw);
            }

            $command = $this->container->make($this->definition->class);
            $result = $this->container->call($command, '__invoke', $named, [Output::class => $out]);
        } catch (CommandFailed $failure) {
            $out->error($failure->getMessage());

            return self::FAILURE;
        }

        return is_int($result) ? $result : self::SUCCESS;
    }

    /**
     * @return string|bool|int|float|list<string>|null
     */
    private static function inputDefault(mixed $value): string|bool|int|float|array|null
    {
        return match (true) {
            is_array($value) => array_values(array_map(static fn (mixed $item): string => is_scalar($item) ? (string) $item : '', $value)),
            is_scalar($value), $value === null => $value,
            default => null,
        };
    }
}
