<?php

declare(strict_types=1);

namespace App\Handlers;

use Kalyx\Core\Http\Exception\Forbidden;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\View\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Pages that exercise one framework feature each.
 */
#[Prefix('/demo', name: 'demo.')]
final readonly class DemoHandler
{
    public function __construct(private Responses $responses)
    {
    }

    /** Route parameters arrive typed; output is escaped. Try /demo/hello/<script>. */
    #[Get('/hello/{name}', name: 'hello')]
    public function hello(string $name): View
    {
        return new View('hello', ['title' => 'Szia', 'name' => $name]);
    }

    #[Get('/vod/{id:\d+}', name: 'vod')]
    public function vod(int $id): ResponseInterface
    {
        return $this->responses->json(['id' => $id, 'type' => get_debug_type($id)]);
    }

    #[Get('/request', name: 'request')]
    public function request(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->json([
            'method' => $request->getMethod(),
            'path' => $request->getUri()->getPath(),
            'query' => $request->getQueryParams(),
            'request_id' => $request->getAttribute('request_id'),
        ]);
    }

    #[Get('/forbidden', name: 'forbidden')]
    public function forbidden(): never
    {
        throw new Forbidden('Ide nem jöhetsz be.');
    }

    #[Get('/error', name: 'error')]
    public function error(): never
    {
        throw new \RuntimeException('Szándékos hiba a hibaoldal teszteléséhez.');
    }
}
