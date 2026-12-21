<?php

declare(strict_types=1);

namespace App\Layers;

use Kalyx\Db\Connection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adds a Server-Timing header: how long the request took and how much of it was the
 * database. Browsers show it in the developer tools (Network → Timing).
 *
 *     Server-Timing: app;dur=4.2, db;dur=1.1;desc="6 queries"
 *
 * Needs 'log' => true on the connection; without it only the total is reported.
 */
final readonly class ServerTiming implements MiddlewareInterface
{
    public function __construct(private Connection $db)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $started = hrtime(true);
        $before = count($this->db->queries());

        $response = $handler->handle($request);

        $queries = array_slice($this->db->queries(), $before);
        $total = (hrtime(true) - $started) / 1e6;
        $database = array_sum(array_column($queries, 'ms'));

        return $response
            ->withHeader('Server-Timing', sprintf(
                'app;dur=%.1f, db;dur=%.1f;desc="%d %s"',
                $total,
                $database,
                count($queries),
                count($queries) === 1 ? 'query' : 'queries',
            ))
            ->withHeader('X-Query-Count', (string) count($queries));
    }
}
