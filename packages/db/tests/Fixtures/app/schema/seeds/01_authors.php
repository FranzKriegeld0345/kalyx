<?php

declare(strict_types=1);

use Kalyx\Db\Database;

return static function (Database $db): void {
    $db->table('authors')->upsert([
        ['name' => 'Magda Szabó', 'email' => 'magda@example.test'],
        ['name' => 'Antal Szerb', 'email' => 'antal@example.test'],
    ], ['email']);
};
