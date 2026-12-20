<?php

declare(strict_types=1);

use Kalyx\Console\Tests\Fixtures\Handlers\ShopHandler;
use Kalyx\Core\Http\Routing\Router;

return static function (Router $routes): void {
    $routes->handlers(ShopHandler::class);
};
