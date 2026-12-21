<?php

declare(strict_types=1);

use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    // Locally SQLite, on the server MySQL: set DB_CONNECTION in .env.
    'default' => $env->get('DB_CONNECTION', 'sqlite'),
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => 'runtime/journal.sqlite',
            // Keep the statements of a request, for the Server-Timing header (App\Layers\ServerTiming).
            'log' => true,
        ],
        'mysql' => [
            'driver' => 'mysql',
            'host' => $env->get('DB_HOST', 'localhost'),
            'port' => $env->int('DB_PORT', 3306),
            'database' => $env->get('DB_DATABASE', 'kalyx_sandbox'),
            'username' => $env->get('DB_USERNAME', 'kalyx_sandbox'),
            'password' => $env->get('DB_PASSWORD', ''),
            'log' => true,
        ],
    ],
];
