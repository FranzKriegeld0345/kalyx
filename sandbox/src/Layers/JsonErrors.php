<?php

declare(strict_types=1);

namespace App\Layers;

use Kalyx\Core\Http\Exception\HttpException;
use Kalyx\Core\Http\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * An API answers in JSON even when the client did not send Accept: application/json.
 * Turns the HTTP exceptions of a handler (NotFound, Forbidden, ...) into
 *
 *     {"error": {"status": 404, "message": "Nincs ilyen bejegyzés."}}
 *
 * Anything else still goes to the error middleware, which logs it.
 */
final readonly class JsonErrors implements MiddlewareInterface
{
    public function __construct(private Responses $responses)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (HttpException $error) {
            $response = $this->responses->json(['error' => [
                'status' => $error->status,
                'message' => $error->getMessage() !== '' ? $error->getMessage() : 'HTTP ' . $error->status,
            ]], $error->status);

            foreach ($error->headers as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        }
    }
}
