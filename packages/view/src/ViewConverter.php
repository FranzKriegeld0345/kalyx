<?php

declare(strict_types=1);

namespace Kalyx\View;

use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\ResultConverter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Lets a handler return a View instead of a response.
 */
final readonly class ViewConverter implements ResultConverter
{
    /**
     * @param \Closure(): ViewRenderer $renderer
     */
    public function __construct(
        private \Closure $renderer,
        private Responses $responses,
    ) {
    }

    public function supports(mixed $result): bool
    {
        return $result instanceof View;
    }

    public function convert(mixed $result, ServerRequestInterface $request): ResponseInterface
    {
        if (!$result instanceof View) {
            throw new \InvalidArgumentException('ViewConverter only converts View objects.');
        }

        $response = $this->responses->html(($this->renderer)()->render($result), $result->status);

        foreach ($result->headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}
