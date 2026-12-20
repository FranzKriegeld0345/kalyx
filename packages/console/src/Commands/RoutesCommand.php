<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Core\Http\Routing\RouteDefinition;
use Kalyx\Core\Http\Routing\Router;

#[Command('routes', 'List the routes: method, path, name, handler, middleware')]
final readonly class RoutesCommand
{
    public function __construct(private Router $router)
    {
    }

    public function __invoke(
        Output $output,
        #[Option('Print JSON for tools')] bool $json = false,
        #[Option('Only routes whose path or name contains this')] string $filter = '',
    ): void {
        $routes = array_values(array_filter(
            $this->router->routes(),
            static fn (RouteDefinition $route): bool => $filter === ''
                || str_contains($route->path, $filter)
                || str_contains($route->name ?? '', $filter),
        ));

        if ($json) {
            $output->json([
                'schema' => AboutCommand::SCHEMA,
                'routes' => array_map(static fn (RouteDefinition $route): array => $route->toArray(), $routes),
            ]);

            return;
        }

        $output->table(['Method', 'Path', 'Name', 'Handler', 'Middleware'], array_map(
            static fn (RouteDefinition $route): array => [
                implode('|', $route->methods),
                $route->path,
                $route->name ?? '',
                self::short($route->handler) . '::' . $route->action,
                implode(', ', array_map(self::short(...), $route->middleware)),
            ],
            $routes,
        ));
        $output->line(sprintf('%d route(s).', count($routes)));
    }

    private static function short(string $class): string
    {
        $position = strrpos($class, '\\');

        return $position === false ? $class : substr($class, $position + 1);
    }
}
