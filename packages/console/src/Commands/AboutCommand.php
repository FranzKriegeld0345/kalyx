<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Composer\InstalledVersions;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Console;
use Kalyx\Console\Output;
use Kalyx\Core\Config\Config;
use Kalyx\Core\Paths;

#[Command('about', 'Framework and PHP version, installed Kalyx packages, caches')]
final readonly class AboutCommand
{
    /** Version of every --json output's shape. Raised only when a field changes meaning or goes away. */
    public const int SCHEMA = 1;

    public function __construct(
        private Paths $paths,
        private Config $config,
    ) {
    }

    public function __invoke(Output $output, #[Option('Print JSON for tools')] bool $json = false): void
    {
        $version = Console::version();
        $debug = $this->config->get('app.debug') === true;
        $routesCached = is_file($this->paths->cache('routes.php'));
        $configCached = is_file($this->paths->cache('config.php'));
        $packages = self::packages();

        if ($json) {
            $output->json([
                'schema' => self::SCHEMA,
                'framework' => ['name' => 'Kalyx', 'version' => $version],
                'php' => PHP_VERSION,
                'packages' => $packages,
                'environment' => ['debug' => $debug, 'routes_cached' => $routesCached, 'config_cached' => $configCached],
            ]);

            return;
        }

        $output->title('Kalyx ' . $version);
        $output->table(['Setting', 'Value'], [
            ['PHP', PHP_VERSION],
            ['Debug', $debug ? 'on' : 'off'],
            ['Routes cached', $routesCached ? 'yes' : 'no'],
            ['Config cached', $configCached ? 'yes' : 'no'],
            ['Project', $this->paths->root()],
        ]);
        $output->table(['Package', 'Version'], array_map(
            static fn (array $package): array => [$package['name'], $package['version']],
            $packages,
        ));
    }

    /**
     * @return list<array{name: string, version: string}>
     */
    private static function packages(): array
    {
        $packages = [];
        $project = InstalledVersions::getRootPackage()['name'];

        foreach (InstalledVersions::getInstalledPackages() as $name) {
            if (str_starts_with($name, 'bencebakos/kalyx-') && $name !== $project) {
                $packages[$name] = ['name' => $name, 'version' => InstalledVersions::getPrettyVersion($name) ?? 'dev'];
            }
        }

        ksort($packages);

        return array_values($packages);
    }
}
