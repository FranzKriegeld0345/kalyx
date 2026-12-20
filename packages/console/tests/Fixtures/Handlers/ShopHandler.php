<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests\Fixtures\Handlers;

use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Urls;
use Psr\Http\Message\ResponseInterface;

final readonly class ShopHandler
{
    public function __construct(private Responses $responses)
    {
    }

    #[Get('/', name: 'home')]
    public function home(Urls $urls): ResponseInterface
    {
        return $this->responses->text($urls->route('product', ['id' => 1]));
    }

    #[Get('/product/{id:\d+}', name: 'product')]
    public function product(int $id): ResponseInterface
    {
        return $this->responses->text('product ' . $id);
    }
}
