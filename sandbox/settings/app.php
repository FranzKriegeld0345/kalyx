<?php

declare(strict_types=1);

use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    'name' => 'Kalyx',
    'url' => $env->require('APP_URL'),
    'debug' => $env->bool('APP_DEBUG'),
];
