<?php

declare(strict_types=1);

use App\Commands\JournalPostsCommand;
use Kalyx\Console\Commands;

return static function (Commands $commands): void {
    $commands->add(JournalPostsCommand::class);
};
