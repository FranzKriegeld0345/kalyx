<?php

declare(strict_types=1);

namespace Kalyx\Console;

use Composer\InstalledVersions;
use Kalyx\Core\Application;
use Kalyx\Core\Container\Container;
use Symfony\Component\Console\Application as SymfonyApplication;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The `kalyx` command line.
 *
 *     // bin/kalyx
 *     $app = Application::create(dirname(__DIR__), [ConsoleProvider::class, AppProvider::class]);
 *     exit(Console::for($app)->run());
 */
final readonly class Console
{
    public function __construct(
        private Container $container,
        private Commands $commands,
    ) {
    }

    public static function for(Application $app): self
    {
        return $app->container->make(self::class);
    }

    /**
     * @param list<string>|null $argv Defaults to the real command line. The first item is the script name.
     */
    public function run(?array $argv = null, ?OutputInterface $output = null): int
    {
        $application = new SymfonyApplication('Kalyx', self::version());
        $application->setAutoExit(false);

        foreach ($this->commands->all() as $definition) {
            $application->addCommand(new SymfonyCommand($definition, $this->container));
        }

        /** @var list<string> $arguments */
        $arguments = $argv ?? ($_SERVER['argv'] ?? []);

        return $application->run(new ArgvInput($arguments), $output ?? new ConsoleOutput());
    }

    public static function version(): string
    {
        if (!class_exists(InstalledVersions::class) || !InstalledVersions::isInstalled('bencebakos/kalyx-console')) {
            return 'dev';
        }

        return InstalledVersions::getPrettyVersion('bencebakos/kalyx-console') ?? 'dev';
    }
}
