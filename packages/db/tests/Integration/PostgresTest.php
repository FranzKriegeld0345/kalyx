<?php

declare(strict_types=1);

namespace Kalyx\Db\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;

/**
 * Runs when KALYX_TEST_PGSQL_DATABASE is set (CI starts a PostgreSQL service), against an
 * empty database: every table in it is dropped.
 */
#[RequiresPhpExtension('pdo_pgsql')]
final class PostgresTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        if (getenv('KALYX_TEST_PGSQL_DATABASE') === false) {
            self::markTestSkipped('Set KALYX_TEST_PGSQL_DATABASE (and _HOST, _PORT, _USERNAME, _PASSWORD) to test PostgreSQL.');
        }

        parent::setUp();
    }

    protected static function settings(): array
    {
        return [
            'driver' => 'pgsql',
            'host' => getenv('KALYX_TEST_PGSQL_HOST') ?: '127.0.0.1',
            'port' => getenv('KALYX_TEST_PGSQL_PORT') ?: '5432',
            'database' => (string) getenv('KALYX_TEST_PGSQL_DATABASE'),
            'username' => getenv('KALYX_TEST_PGSQL_USERNAME') ?: 'postgres',
            'password' => getenv('KALYX_TEST_PGSQL_PASSWORD') ?: '',
        ];
    }
}
