<?php

declare(strict_types=1);

use App\Commands\JournalAdminCommand;
use App\Commands\JournalNewCommand;
use App\Commands\JournalPostsCommand;
use App\Commands\JournalStatsCommand;
use Kalyx\Console\Commands;

return static function (Commands $commands): void {
    $commands->add(JournalPostsCommand::class);
    $commands->add(JournalStatsCommand::class);
    $commands->add(JournalNewCommand::class);
    $commands->add(JournalAdminCommand::class);
};
