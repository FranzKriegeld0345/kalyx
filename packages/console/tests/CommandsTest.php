<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests;

use Kalyx\Console\CommandDefinition;
use Kalyx\Console\Commands;
use Kalyx\Console\Tests\Fixtures\Commands\DuplicateGreetCommand;
use Kalyx\Console\Tests\Fixtures\Commands\GreetCommand;
use Kalyx\Console\Tests\Fixtures\Commands\NoAttributeCommand;
use Kalyx\Console\Tests\Fixtures\Commands\NoInvokeCommand;
use Kalyx\Console\Tests\Fixtures\Commands\TrueFlagCommand;

require_once __DIR__ . '/Fixtures/Commands/BrokenCommands.php';

final class CommandsTest extends ConsoleTestCase
{
    public function testParametersBecomeArgumentsAndOptions(): void
    {
        $definition = CommandDefinition::fromClass(GreetCommand::class);
        $parameters = [];

        foreach ($definition->parameters as $parameter) {
            $parameters[$parameter->name] = [$parameter->isOption ? 'option' : 'argument', $parameter->type, $parameter->required];
        }

        self::assertSame('greet', $definition->name);
        self::assertSame(['hi'], $definition->aliases);
        self::assertSame([
            'name' => ['argument', 'string', true],
            'times' => ['option', 'int', false],
            'loud' => ['option', 'bool', false],
            'ratio' => ['option', 'float', false],
            'tags' => ['option', 'array', false],
            'greeting-word' => ['option', 'string', false],
        ], $parameters);
        self::assertNotNull($definition->source);
        self::assertStringEndsWith('GreetCommand.php', $definition->source->file);
    }

    public function testArgumentsOptionsAndServicesReachTheCommand(): void
    {
        [$code, $output] = $this->kalyx('greet Bence -t 2 --loud --ratio=0.5 --tags=a --tags=b --greeting-word=Szia');

        self::assertSame(0, $code, $output);
        self::assertSame("SZIA, BENCE! (SHOP)\nSZIA, BENCE! (SHOP)\nratio=0.5 tags=a,b\n", $output);
    }

    public function testDefaultsAndAliases(): void
    {
        [$code, $output] = $this->kalyx('hi Bence');

        self::assertSame(0, $code);
        self::assertSame("Hello, Bence! (Shop)\nratio=1.5 tags=\n", $output);
    }

    public function testOutputPrintsTagsAsText(): void
    {
        [, $output] = $this->kalyx(['greet', '<error>x</error>']);

        self::assertStringStartsWith("Hello, <error>x</error>! (Shop)\n", $output);
    }

    public function testTheReturnedIntIsTheExitCode(): void
    {
        self::assertSame(3, $this->kalyx('greet nobody')[0]);
    }

    public function testWrongTypesAreRefused(): void
    {
        [$code, $output] = $this->kalyx('greet Bence --times=many');

        self::assertSame(1, $code);
        self::assertStringContainsString('--times must be a whole number, "many" given.', $output);
    }

    public function testMissingArgumentsAreRefused(): void
    {
        [$code, $output] = $this->kalyx('greet');

        self::assertSame(1, $code);
        self::assertStringContainsString('missing: "name"', $output);
    }

    public function testCommandFailedPrintsItsMessageAsText(): void
    {
        [$code, $output] = $this->kalyx('fail');

        self::assertSame(1, $code);
        self::assertStringContainsString('Nothing to do for <b>you</b>.', $output);
    }

    public function testTheListShowsBuiltInAndApplicationCommands(): void
    {
        [$code, $output] = $this->kalyx('list');

        self::assertSame(0, $code);

        foreach (['about', 'routes', 'graph', 'route:cache', 'make:handler', 'serve', 'greet', 'fail'] as $name) {
            self::assertStringContainsString($name, $output);
        }
    }

    public function testBrokenCommandsAreRefusedWhenRegistered(): void
    {
        $cases = [
            NoAttributeCommand::class => 'has no #[Command] attribute',
            NoInvokeCommand::class => 'needs an __invoke() method',
            TrueFlagCommand::class => 'flag $enabled must default to false',
        ];

        foreach ($cases as $class => $message) {
            try {
                new Commands()->add($class);
                self::fail($class . ' was accepted.');
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString($message, $e->getMessage());
            }
        }

        $commands = new Commands();
        $commands->add(GreetCommand::class);
        $this->expectExceptionMessage('The command name "greet" is used by both');
        $commands->add(DuplicateGreetCommand::class);
    }
}
