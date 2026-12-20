<?php

declare(strict_types=1);

use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    'name' => 'Shop',
    'url' => 'https://shop.test',
    'debug' => $env->bool('APP_DEBUG'),
    'key' => $env->get('APP_KEY', 'not-set'),
    'admins' => ['a@shop.test'],
];
