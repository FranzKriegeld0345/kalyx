<?php

declare(strict_types=1);

use App\Handlers\DemoHandler;
use App\Handlers\HomeHandler;
use App\Handlers\JournalHandler;
use App\Handlers\RoutesHandler;
use App\Handlers\ViewsHandler;
use Kalyx\Core\Http\Routing\Router;

return static function (Router $routes): void {
    $routes->handlers(
        HomeHandler::class,
        DemoHandler::class,
        RoutesHandler::class,
        ViewsHandler::class,
        JournalHandler::class,
    );
};
