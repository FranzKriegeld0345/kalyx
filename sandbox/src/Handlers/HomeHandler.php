<?php

declare(strict_types=1);

namespace App\Handlers;

use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\View\View;

final class HomeHandler
{
    #[Get('/', name: 'home')]
    public function index(): View
    {
        return new View('home', [
            'title' => 'Kalyx – tesztoldal',
            'packages' => [
                ['name' => 'kalyx-core', 'what' => 'Kernel, router, middleware, konténer, Paths, config', 'status' => 'kész'],
                ['name' => 'kalyx-view', 'what' => 'PHP-sablonok automatikus escape-pel, layoutok, komponensek', 'status' => 'kész'],
                ['name' => 'kalyx-db', 'what' => 'MySQL, PostgreSQL, SQLite: query builder, migrációk, seedek', 'status' => 'kész'],
                ['name' => 'kalyx-security', 'what' => 'Session, CSRF, belépés, jogosultságok, rate limit', 'status' => 'kész'],
                ['name' => 'kalyx-console', 'what' => 'CLI, generátorok, introspekció', 'status' => 'kész'],
            ],
        ]);
    }
}
