<?php

declare(strict_types=1);

use App\Policies\CommentPolicy;
use App\Records\Comment;
use Kalyx\Core\Config\Env;

return static fn (Env $env): array => [
    // Written into .env by `kalyx key:generate`.
    'key' => $env->get('APP_KEY', ''),
    'session' => ['store' => 'database'],
    'sign_in_route' => 'journal.sign-in',
    'policies' => [Comment::class => CommentPolicy::class],
];
