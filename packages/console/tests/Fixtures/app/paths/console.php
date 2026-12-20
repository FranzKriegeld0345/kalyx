<?php

declare(strict_types=1);

use Kalyx\Console\Commands;
use Kalyx\Console\Tests\Fixtures\Commands\FailCommand;
use Kalyx\Console\Tests\Fixtures\Commands\GreetCommand;

return static function (Commands $commands): void {
    $commands->add(GreetCommand::class, FailCommand::class);
};
