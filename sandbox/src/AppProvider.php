<?php

declare(strict_types=1);

namespace App;

use App\Records\AdminRepository;
use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;
use Kalyx\Security\Auth\Users;

/**
 * The application's own services. Everything that is not here is autowired.
 */
final class AppProvider implements ServiceProvider
{
    public function register(Container $container): void
    {
        $container->bind(Users::class, AdminRepository::class);
    }
}
