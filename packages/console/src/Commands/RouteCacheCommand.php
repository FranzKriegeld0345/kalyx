<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Files;
use Kalyx\Core\Http\Routing\RouteLoader;
use Kalyx\Core\Paths;

#[Command('route:cache', 'Write the route table to one file, so requests do not rebuild it')]
final readonly class RouteCacheCommand
{
    public function __construct(
        private Paths $paths,
        private RouteLoader $loader,
    ) {
    }

    public function __invoke(Output $output): void
    {
        // Always from the route file, never from an older cache.
        $router = $this->loader->fromFile($this->paths->routes('web.php'));
        Files::write($this->paths->cache('routes.php'), $router->export());

        $output->success(sprintf('%d route(s) cached. Run route:cache again after changing a route.', count($router->routes())));
    }
}
