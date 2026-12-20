<?php

declare(strict_types=1);

namespace Kalyx\Db\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension('pdo_sqlite')]
final class SqliteTest extends DatabaseTestCase
{
    protected static function settings(): array
    {
        return ['driver' => 'sqlite', 'database' => ':memory:'];
    }
}
