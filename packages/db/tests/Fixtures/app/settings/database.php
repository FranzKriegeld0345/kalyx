<?php

declare(strict_types=1);

use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    'default' => 'main',
    'connections' => [
        'main' => ['driver' => 'sqlite', 'database' => $env->get('DB_FILE', 'runtime/test.sqlite')],
    ],
];
