<?php

declare(strict_types=1);

namespace Kalyx\Console;

use Kalyx\Console\Commands\AboutCommand;
use Kalyx\Console\Commands\CacheClearCommand;
use Kalyx\Console\Commands\ConfigCacheCommand;
use Kalyx\Console\Commands\ConfigClearCommand;
use Kalyx\Console\Commands\ConfigCommand;
use Kalyx\Console\Commands\GraphCommand;
use Kalyx\Console\Commands\MakeCommandCommand;
use Kalyx\Console\Commands\MakeComponentCommand;
use Kalyx\Console\Commands\MakeHandlerCommand;
use Kalyx\Console\Commands\MakeLayerCommand;
use Kalyx\Console\Commands\PathsCommand;
use Kalyx\Console\Commands\RouteCacheCommand;
use Kalyx\Console\Commands\RouteClearCommand;
use Kalyx\Console\Commands\RoutesCommand;
use Kalyx\Console\Commands\ServeCommand;
use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;
use Kalyx\Core\Paths;

/**
 * Registers the built-in commands, then the application's own from paths/console.php:
 *
 *     return static function (Commands $commands): void {
 *         $commands->add(SendNotifications::class);
 *     };
 */
final class ConsoleProvider implements ServiceProvider
{
    /** @var list<class-string> */
    public const array COMMANDS = [
        AboutCommand::class,
        RoutesCommand::class,
        ConfigCommand::class,
        PathsCommand::class,
        GraphCommand::class,
        RouteCacheCommand::class,
        RouteClearCommand::class,
        ConfigCacheCommand::class,
        ConfigClearCommand::class,
        CacheClearCommand::class,
        MakeHandlerCommand::class,
        MakeLayerCommand::class,
        MakeCommandCommand::class,
        MakeComponentCommand::class,
        ServeCommand::class,
    ];

    public function register(Container $container): void
    {
        $container->bind(Commands::class, static function (Container $c): Commands {
            $commands = new Commands();
            $commands->add(...self::COMMANDS);

            $file = $c->make(Paths::class)->routes('console.php');

            if (is_file($file)) {
                $register = (static fn (string $file): mixed => require $file)($file);

                if (!$register instanceof \Closure) {
                    throw new \UnexpectedValueException(sprintf('%s must return a closure: static function (Commands $commands): void.', $file));
                }

                $c->call($register, '__invoke', [], [Commands::class => $commands]);
            }

            return $commands;
        });
    }
}
