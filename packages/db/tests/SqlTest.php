<?php

declare(strict_types=1);

namespace Kalyx\Db\Tests;

use Kalyx\Db\Connection;
use Kalyx\Db\Dialect\Dialect;
use Kalyx\Db\Dialect\MySqlDialect;
use Kalyx\Db\Dialect\PostgresDialect;
use Kalyx\Db\Dialect\SqliteDialect;
use Kalyx\Db\Query\Query;
use Kalyx\Db\Raw;
use Kalyx\Db\Schema\Blueprint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The SQL each dialect writes, checked without a database.
 */
final class SqlTest extends TestCase
{
    private static function connection(Dialect $dialect): Connection
    {
        return new Connection('test', $dialect, static fn (): \PDO => throw new \LogicException('No database in this test.'));
    }

    private static function mysql(string $table = 'vods'): Query
    {
        return self::connection(new MySqlDialect())->table($table);
    }

    private static function pgsql(string $table = 'vods'): Query
    {
        return self::connection(new PostgresDialect())->table($table);
    }

    private static function sqlite(string $table = 'vods'): Query
    {
        return self::connection(new SqliteDialect())->table($table);
    }

    public function testSelectWithEverything(): void
    {
        $query = self::mysql()
            ->select('vods.id', 'vods.title as heading', new Raw('COUNT(*) AS plays'))
            ->leftJoin('plays', 'plays.vod_id', '=', 'vods.id')
            ->where('vods.status', 'live')
            ->where(static fn (Query $q): Query => $q->where('views', '>', 100)->orWhere('featured', true))
            ->whereIn('category_id', [1, 2])
            ->whereNull('deleted_at')
            ->groupBy('vods.id', 'vods.title')
            ->havingRaw('COUNT(*) > ?', [5])
            ->orderByDesc('plays')
            ->forPage(3, 20);

        self::assertSame(
            'SELECT `vods`.`id`, `vods`.`title` AS `heading`, COUNT(*) AS plays FROM `vods` LEFT JOIN `plays` ON `plays`.`vod_id` = `vods`.`id`'
            . ' WHERE `vods`.`status` = ? AND (`views` > ? OR `featured` = ?) AND `category_id` IN (?, ?) AND `deleted_at` IS NULL'
            . ' GROUP BY `vods`.`id`, `vods`.`title` HAVING (COUNT(*) > ?) ORDER BY `plays` DESC LIMIT 20 OFFSET 40',
            $query->toSql(),
        );
        self::assertSame(['live', 100, true, 1, 2, 5], $query->bindings());
    }

    public function testQuotingPerDialect(): void
    {
        self::assertSame('SELECT "id" FROM "vods" WHERE "vods"."id" = ?', self::pgsql()->select('id')->where('vods.id', 1)->toSql());
        self::assertSame('SELECT "id" FROM "vods" WHERE "vods"."id" = ?', self::sqlite()->select('id')->where('vods.id', 1)->toSql());
    }

    public function testOffsetWithoutLimit(): void
    {
        self::assertSame('SELECT * FROM `vods` LIMIT ' . PHP_INT_MAX . ' OFFSET 10', self::mysql()->offset(10)->toSql());
        self::assertSame('SELECT * FROM "vods" OFFSET 10', self::pgsql()->offset(10)->toSql());
        self::assertSame('SELECT * FROM "vods" LIMIT -1 OFFSET 10', self::sqlite()->offset(10)->toSql());
    }

    public function testQueriesAreImmutable(): void
    {
        $base = self::mysql()->where('status', 'live');
        $limited = $base->limit(5);

        self::assertSame('SELECT * FROM `vods` WHERE `status` = ?', $base->toSql());
        self::assertSame('SELECT * FROM `vods` WHERE `status` = ? LIMIT 5', $limited->toSql());
    }

    public function testNullComparisonsAndEmptyLists(): void
    {
        self::assertSame('SELECT * FROM `vods` WHERE `a` IS NULL AND `b` IS NOT NULL', self::mysql()->where('a', null)->where('b', '!=', null)->toSql());
        self::assertSame('SELECT * FROM `vods` WHERE 1 = 0 AND 1 = 1', self::mysql()->whereIn('id', [])->whereNotIn('id', [])->toSql());
    }

    public function testWhereContainsMatchesTextLiterally(): void
    {
        $query = self::mysql()->whereContains(['title', 'body'], '50%_off!');

        self::assertSame("SELECT * FROM `vods` WHERE (`title` LIKE ? ESCAPE '!' OR `body` LIKE ? ESCAPE '!')", $query->toSql());
        self::assertSame(['%50!%!_off!!%', '%50!%!_off!!%'], $query->bindings());
        self::assertStringContainsString('"title" ILIKE ?', self::pgsql()->whereContains('title', 'x')->toSql());
    }

    public function testSubqueries(): void
    {
        $tagged = self::mysql('vod_tags')->select('vod_id')->where('tag', 'speedrun');
        $query = self::mysql()->where('status', 'live')->whereIn('id', $tagged);

        self::assertSame('SELECT * FROM `vods` WHERE `status` = ? AND `id` IN (SELECT `vod_id` FROM `vod_tags` WHERE `tag` = ?)', $query->toSql());
        self::assertSame(['live', 'speedrun'], $query->bindings());
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function badNames(): iterable
    {
        yield 'injection' => ['id; DROP TABLE users'];
        yield 'quote' => ['na`me'];
        yield 'space' => ['first name'];
        yield 'empty' => [''];
        yield 'too deep' => ['a.b.c.d'];
    }

    #[DataProvider('badNames')]
    public function testUnsafeNamesAreRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('is not a valid table or column name');

        self::mysql()->where($name, 1);
    }

    public function testUnknownOperatorsAndDirectionsAreRefused(): void
    {
        foreach ([
            static fn (): Query => self::mysql()->where('id', '= 1 OR 1 =', 1),
            static fn (): Query => self::mysql()->orderBy('id', 'desc; DROP'),
            static fn (): Query => self::mysql()->join('a', 'a.id', '=', 'b.id', 'NATURAL'),
        ] as $build) {
            try {
                $build();
                self::fail('Accepted an unsafe value.');
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testUpdateAndDeleteRefuseTheWholeTable(): void
    {
        foreach ([static fn (): int => self::mysql()->update(['a' => 1]), static fn (): int => self::mysql()->delete()] as $write) {
            try {
                $write();
                self::fail('Changed every row without asking.');
            } catch (\LogicException $e) {
                self::assertStringContainsString('->everyRow()', $e->getMessage());
            }
        }
    }

    public function testUpsertPerDialect(): void
    {
        $mysql = new MySqlDialect();
        $sqlite = new SqliteDialect();

        self::assertSame(' ON DUPLICATE KEY UPDATE `name` = VALUES(`name`)', $mysql->upsert(['email'], ['name']));
        self::assertSame(' ON CONFLICT ("email") DO UPDATE SET "name" = excluded."name"', $sqlite->upsert(['email'], ['name']));
        self::assertSame(' ON CONFLICT ("email") DO NOTHING', $sqlite->upsert(['email'], []));
        self::assertSame(' RETURNING "id"', new PostgresDialect()->returning('id'));
        self::assertSame('', $mysql->returning('id'));
    }

    public function testCreateTablePerDialect(): void
    {
        $define = static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('authors')->cascadeOnDelete();
            $table->string('slug', 120)->unique();
            $table->boolean('live')->default(false);
            $table->dateTime('published_at')->nullable();
        };

        $statements = [];

        foreach ([new MySqlDialect(), new PostgresDialect(), new SqliteDialect()] as $dialect) {
            $blueprint = new Blueprint('posts', true);
            $define($blueprint);
            $statements[$dialect->name()] = $dialect->createTable($blueprint);
        }

        self::assertSame([
            "CREATE TABLE `posts` (\n    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,\n    `author_id` BIGINT UNSIGNED NOT NULL,\n"
            . "    `slug` VARCHAR(120) NOT NULL,\n    `live` TINYINT(1) NOT NULL DEFAULT 0,\n    `published_at` DATETIME NULL,\n"
            . "    FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE CASCADE\n) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci",
            'CREATE UNIQUE INDEX `posts_slug_unique` ON `posts` (`slug`)',
        ], $statements['mysql']);

        self::assertSame(
            "CREATE TABLE \"posts\" (\n    \"id\" BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,\n    \"author_id\" BIGINT NOT NULL,\n"
            . "    \"slug\" VARCHAR(120) NOT NULL,\n    \"live\" BOOLEAN NOT NULL DEFAULT FALSE,\n    \"published_at\" TIMESTAMP(0) WITHOUT TIME ZONE NULL,\n"
            . "    FOREIGN KEY (\"author_id\") REFERENCES \"authors\" (\"id\") ON DELETE CASCADE\n)",
            $statements['pgsql'][0],
        );

        self::assertStringStartsWith("CREATE TABLE \"posts\" (\n    \"id\" INTEGER PRIMARY KEY AUTOINCREMENT,", $statements['sqlite'][0]);
    }

    public function testLongIndexNamesAreShortened(): void
    {
        $name = Blueprint::indexName('a_very_long_table_name_for_testing', ['first_long_column', 'second_long_column'], 'unique');

        self::assertSame(60, strlen($name));
        self::assertStringStartsWith('a_very_long_table_name_for_testing_first_long_colum_', $name);
    }

    public function testDefaultsAreEscaped(): void
    {
        self::assertSame("'it''s'", new MySqlDialect()->literal("it's"));
        self::assertSame('CURRENT_TIMESTAMP', new MySqlDialect()->literal(new Raw('CURRENT_TIMESTAMP')));
    }

    public function testBadCharsetsAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MySqlDialect("utf8mb4' ; DROP");
    }
}
