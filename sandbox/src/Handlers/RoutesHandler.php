<?php

declare(strict_types=1);

namespace App\Handlers;

use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\RouteDefinition;
use Kalyx\Core\Http\Routing\Router;
use Kalyx\View\View;
use Psr\Http\Message\ResponseInterface;

/**
 * The route table, read from the router: a preview of `kalyx routes`.
 */
final readonly class RoutesHandler
{
    public function __construct(
        private Router $router,
        private Responses $responses,
    ) {
    }

    #[Get('/routes', name: 'routes')]
    public function index(): View
    {
        return new View('routes', ['title' => 'Route-ok', 'routes' => $this->rows()]);
    }

    #[Get('/routes.json', name: 'routes.json')]
    public function json(): ResponseInterface
    {
        return $this->responses->json(['schema' => 1, 'routes' => $this->rows()]);
    }

    /**
     * @return list<array{methods: string, path: string, name: string, handler: string, middleware: list<string>}>
     */
    private function rows(): array
    {
        return array_map(static fn (RouteDefinition $route): array => [
            'methods' => implode(', ', $route->methods),
            'path' => $route->path,
            'name' => $route->name ?? '',
            'handler' => $route->handler . '::' . $route->action,
            'middleware' => $route->middleware,
        ], $this->router->routes());
    }
}
