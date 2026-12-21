<?php

declare(strict_types=1);

use App\Handlers\DemoHandler;
use App\Handlers\HomeHandler;
use App\Handlers\JournalAdminHandler;
use App\Handlers\JournalApiHandler;
use App\Handlers\JournalCommentHandler;
use App\Handlers\JournalHandler;
use App\Handlers\JournalSignInHandler;
use App\Handlers\RoutesHandler;
use App\Handlers\ViewsHandler;
use Kalyx\Core\Http\Routing\Router;

return static function (Router $routes): void {
    $routes->handlers(
        HomeHandler::class,
        DemoHandler::class,
        RoutesHandler::class,
        ViewsHandler::class,
        // Before JournalHandler, whose post route would also match /naplo/belepes and /naplo/admin.
        JournalSignInHandler::class,
        JournalAdminHandler::class,
        JournalCommentHandler::class,
        JournalHandler::class,
        JournalApiHandler::class,
    );
};
