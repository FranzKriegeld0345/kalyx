<?php

declare(strict_types=1);

use Kalyx\Core\Http\Routing\Router;
use Kalyx\View\Tests\Fixtures\Handlers\VodHandler;

return static function (Router $routes): void {
    $routes->handlers(VodHandler::class);
};
