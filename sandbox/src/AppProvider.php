<?php

declare(strict_types=1);

namespace App;

use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;

/**
 * The application's own services. Empty for now: everything here is autowired.
 */
final class AppProvider implements ServiceProvider
{
    public function register(Container $container): void
    {
    }
}
