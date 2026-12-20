<?php

declare(strict_types=1);

namespace Kalyx\Db\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;

/**
 * Runs when KALYX_TEST_MYSQL_DATABASE is set (CI starts a MySQL service), against an empty
 * database: every table in it is dropped.
 */
#[RequiresPhpExtension('pdo_mysql')]
final class MySqlTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        if (getenv('KALYX_TEST_MYSQL_DATABASE') === false) {
            self::markTestSkipped('Set KALYX_TEST_MYSQL_DATABASE (and _HOST, _PORT, _USERNAME, _PASSWORD) to test MySQL.');
        }

        parent::setUp();
    }

    protected static function settings(): array
    {
        return [
            'driver' => 'mysql',
            'host' => getenv('KALYX_TEST_MYSQL_HOST') ?: '127.0.0.1',
            'port' => getenv('KALYX_TEST_MYSQL_PORT') ?: '3306',
            'database' => (string) getenv('KALYX_TEST_MYSQL_DATABASE'),
            'username' => getenv('KALYX_TEST_MYSQL_USERNAME') ?: 'root',
            'password' => getenv('KALYX_TEST_MYSQL_PASSWORD') ?: '',
        ];
    }
}
