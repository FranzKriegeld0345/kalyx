<?php

declare(strict_types=1);

use App\AppProvider;
use Kalyx\Core\Application;
use Kalyx\Db\DbProvider;
use Kalyx\Security\SecurityProvider;
use Kalyx\View\ViewProvider;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('Europe/Budapest');

Application::create(dirname(__DIR__), [ViewProvider::class, DbProvider::class, SecurityProvider::class, AppProvider::class])->run();
