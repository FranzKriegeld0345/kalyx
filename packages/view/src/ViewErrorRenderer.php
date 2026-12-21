<?php

declare(strict_types=1);

namespace Kalyx\View;

use Kalyx\Core\Http\Error\DefaultErrorRenderer;
use Kalyx\Core\Http\Error\ErrorRenderer;
use Kalyx\Core\Http\Exception\HttpException;
use Kalyx\Core\Http\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Error pages from screens/errors/<status>.php (or errors/default.php), with the layout.
 * JSON requests, missing templates and a template that fails itself fall back to the core page.
 *
 * Template data: $status, $title, $requestId, $path (the request path, to pick a layout by
 * site section), and $error only when debug is on.
 */
final readonly class ViewErrorRenderer implements ErrorRenderer
{
    public function __construct(
        private ViewRenderer $views,
        private Responses $responses,
        private DefaultErrorRenderer $fallback,
    ) {
    }

    public function render(ServerRequestInterface $request, \Throwable $error, int $status, bool $debug): ResponseInterface
    {
        $name = $this->views->exists('errors/' . $status) ? 'errors/' . $status : 'errors/default';

        if (str_contains($request->getHeaderLine('Accept'), 'application/json') || !$this->views->exists($name)) {
            return $this->fallback->render($request, $error, $status, $debug);
        }

        $requestId = $request->getAttribute('request_id');

        try {
            $html = $this->views->render(new View($name, [
                'status' => $status,
                'title' => $error instanceof HttpException && $error->getMessage() !== '' ? $error->getMessage() : null,
                'requestId' => is_string($requestId) ? $requestId : null,
                'path' => $request->getUri()->getPath(),
                'error' => $debug ? $error : null,
            ]));
        } catch (\Throwable) {
            return $this->fallback->render($request, $error, $status, $debug);
        }

        return $this->responses->html($html, $status);
    }
}
