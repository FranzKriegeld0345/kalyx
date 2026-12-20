<?php

declare(strict_types=1);

use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    'debug' => $env->bool('APP_DEBUG'),
];
