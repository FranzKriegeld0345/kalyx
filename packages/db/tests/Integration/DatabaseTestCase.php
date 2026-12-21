<?php

declare(strict_types=1);

namespace Kalyx\Db\Tests\Integration;

use Kalyx\Db\Connection;
use Kalyx\Db\Database;
use Kalyx\Db\Migrations\Migrator;
use Kalyx\Db\Query\Query;
use Kalyx\Db\QueryException;
use Kalyx\Db\Raw;
use Kalyx\Db\Rows;
use Kalyx\Db\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

/**
 * The same tests on every database. Each subclass gives the connection settings, or
 * skips when that database is not available.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Connection $db;

    /**
     * @return array<string, mixed>
     */
    abstract protected static function settings(): array;

    protected function setUp(): void
    {
        $database = new Database(['default' => 'test', 'connections' => ['test' => static::settings()]], sys_get_temp_dir());
        $this->db = $database->connection();
        $this->dropAllTables();

        new Migrator($this->db, __DIR__ . '/../Fixtures/app/schema/changes')->migrate();
    }

    protected function tearDown(): void
    {
        if (!isset($this->db)) {
            return;
        }

        $this->dropAllTables();
        $this->db->disconnect();
    }

    private function dropAllTables(): void
    {
        $schema = $this->db->schema();
        $tables = $schema->tables();

        // Children first: books refers to authors.
        usort($tables, static fn (string $a, string $b): int => ($b === 'books') <=> ($a === 'books'));

        foreach ($tables as $table) {
            $schema->drop($table);
        }
    }

    private function author(string $name = 'Magda', string $email = 'magda@example.test'): int
    {
        $id = $this->db->table('authors')->insertGetId(['name' => $name, 'email' => $email]);
        self::assertIsInt($id);

        return $id;
    }

    public function testMigrationsCreatedTheTables(): void
    {
        $schema = $this->db->schema();

        self::assertTrue($schema->hasTable('authors'));
        self::assertTrue($schema->hasColumn('books', 'pages'));
        self::assertFalse($schema->hasColumn('books', 'nope'));
        self::assertSame(['authors', 'books', 'kalyx_migrations'], $schema->tables());
    }

    public function testInsertSelectUpdateDelete(): void
    {
        $magda = $this->author();
        $antal = $this->author('Antal', 'antal@example.test');

        self::assertSame(2, $this->db->table('books')->insert([
            ['author_id' => $magda, 'title' => 'Az ajtó', 'price' => 12.5, 'published_at' => new \DateTimeImmutable('1987-01-01 10:00:00')],
            ['author_id' => $antal, 'title' => 'Utas és holdvilág', 'price' => 9.9, 'published_at' => null],
        ]));

        $book = $this->db->table('books')->where('title', 'Az ajtó')->first();
        self::assertNotNull($book);
        self::assertSame($magda, $book['author_id']);
        self::assertSame('1987-01-01 10:00:00', $book['published_at']);
        self::assertEquals(12.5, $book['price']);

        self::assertSame(1, $this->db->table('books')->where('id', $book['id'])->increment('views', 5, ['pages' => 300]));
        self::assertSame(5, $this->db->table('books')->where('id', $book['id'])->value('views'));

        self::assertSame(1, $this->db->table('books')->whereNull('published_at')->delete());
        self::assertSame(1, $this->db->table('books')->count());
    }

    public function testBooleansRoundTrip(): void
    {
        $this->author();
        $this->db->table('authors')->insert(['name' => 'Off', 'email' => 'off@example.test', 'active' => false]);

        self::assertSame(['magda@example.test'], $this->db->table('authors')->where('active', true)->pluck('email'));
        self::assertSame(['off@example.test'], $this->db->table('authors')->where('active', false)->pluck('email'));
    }

    public function testJoinsGroupsAndAggregates(): void
    {
        $magda = $this->author();
        $antal = $this->author('Antal', 'antal@example.test');

        $this->db->table('books')->insert([
            ['author_id' => $magda, 'title' => 'A', 'views' => 10],
            ['author_id' => $magda, 'title' => 'B', 'views' => 20],
            ['author_id' => $antal, 'title' => 'C', 'views' => 5],
        ]);

        $rows = $this->db->table('authors')
            ->select('authors.name', new Raw('COUNT(*) AS books'), new Raw('SUM(books.views) AS views'))
            ->join('books', 'books.author_id', '=', 'authors.id')
            ->groupBy('authors.name')
            ->orderBy('authors.name')
            ->get();

        self::assertSame(['Antal', 'Magda'], array_column($rows, 'name'));
        self::assertEquals([1, 2], array_column($rows, 'books'));
        self::assertEquals([5, 30], array_column($rows, 'views'));

        self::assertSame(2, $this->db->table('books')->groupBy('author_id')->select('author_id')->count());
        self::assertEquals(35, $this->db->table('books')->sum('views'));
        self::assertEquals(20, $this->db->table('books')->max('views'));
        self::assertTrue($this->db->table('books')->where('views', '>', 15)->exists());
        self::assertFalse($this->db->table('books')->where('views', '>', 100)->exists());
    }

    public function testWhereContains(): void
    {
        $author = $this->author();
        $this->db->table('books')->insert([
            ['author_id' => $author, 'title' => 'Az ajtó'],
            ['author_id' => $author, 'title' => '100% Magda'],
            ['author_id' => $author, 'title' => 'Mózeskönyv'],
        ]);

        self::assertSame(['100% Magda'], $this->db->table('books')->whereContains('title', '0%')->pluck('title'));
        self::assertSame(['100% Magda'], $this->db->table('books')->whereContains(['title'], 'MAGDA')->pluck('title'));
        self::assertSame([], $this->db->table('books')->whereContains('title', '_')->pluck('title'));
        self::assertSame(3, $this->db->table('books')->whereContains('title', '')->count());
    }

    public function testPaginate(): void
    {
        $author = $this->author();
        $this->db->table('books')->insert(array_map(
            static fn (int $i): array => ['author_id' => $author, 'title' => 'Book ' . $i, 'views' => $i],
            range(1, 7),
        ));

        $page = $this->db->table('books')->orderBy('views')->paginate(3, 3);

        self::assertSame(7, $page->total);
        self::assertSame(3, $page->lastPage());
        self::assertSame(['Book 7'], array_column($page->items, 'title'));
        self::assertFalse($page->hasNext());
        self::assertTrue($page->hasPrevious());
    }

    public function testUpsert(): void
    {
        $this->db->table('authors')->upsert([
            ['name' => 'Magda', 'email' => 'magda@example.test'],
            ['name' => 'Antal', 'email' => 'antal@example.test'],
        ], ['email']);
        $this->db->table('authors')->upsert(['name' => 'Szabó Magda', 'email' => 'magda@example.test'], ['email']);

        self::assertSame(2, $this->db->table('authors')->count());
        self::assertSame('Szabó Magda', $this->db->table('authors')->where('email', 'magda@example.test')->value('name'));
    }

    public function testTransactionsCommitRollBackAndNest(): void
    {
        $this->db->transaction(function (Connection $db): void {
            $this->author('Kept', 'kept@example.test');

            try {
                $db->transaction(function (): void {
                    $this->author('Inner', 'inner@example.test');

                    throw new \RuntimeException('inner fails');
                });
            } catch (\RuntimeException) {
                // Only the inner part is undone.
            }
        });

        try {
            $this->db->transaction(function (): void {
                $this->author('Lost', 'lost@example.test');

                throw new \RuntimeException('outer fails');
            });
        } catch (\RuntimeException) {
        }

        self::assertSame(['Kept'], $this->db->table('authors')->pluck('name'));
        self::assertFalse($this->db->inTransaction());
    }

    public function testConstraintViolationsAreRecognisedWithoutLeakingValues(): void
    {
        $this->author();

        try {
            $this->author('Again', 'magda@example.test');
            self::fail('A duplicate email was accepted.');
        } catch (QueryException $e) {
            self::assertTrue($e->isConstraintViolation());
            self::assertStringContainsString('INSERT INTO', $e->getMessage());
            self::assertStringContainsString('?', $e->sql);
            self::assertStringNotContainsString('Again', $e->sql);
        }
    }

    public function testForeignKeysCascade(): void
    {
        $author = $this->author();
        $this->db->table('books')->insert(['author_id' => $author, 'title' => 'Az ajtó']);

        $this->db->table('authors')->where('id', $author)->delete();

        self::assertSame(0, $this->db->table('books')->count());
    }

    public function testRowsHelpersLoadRelatedRowsInOneQuery(): void
    {
        $magda = $this->author();
        $antal = $this->author('Antal', 'antal@example.test');
        $this->db->table('books')->insert([
            ['author_id' => $magda, 'title' => 'A'],
            ['author_id' => $magda, 'title' => 'B'],
            ['author_id' => $antal, 'title' => 'C'],
        ]);

        $authors = $this->db->table('authors')->orderBy('id')->get();
        $books = Rows::groupBy(
            $this->db->table('books')->whereIn('author_id', Rows::pluck($authors, 'id'))->orderBy('title')->get(),
            'author_id',
        );

        self::assertSame(['A', 'B'], array_column($books[$magda], 'title'));
        self::assertSame(['C'], array_column($books[$antal], 'title'));
    }

    public function testSchemaChanges(): void
    {
        $schema = $this->db->schema();

        $schema->table('authors', static function (Blueprint $table): void {
            $table->string('country', 2)->nullable()->index();
            $table->renameColumn('name', 'full_name');
        });
        self::assertTrue($schema->hasColumn('authors', 'country'));
        self::assertTrue($schema->hasColumn('authors', 'full_name'));

        $schema->table('authors', static function (Blueprint $table): void {
            $table->dropIndex('authors_country_index');
            $table->dropColumn('country');
        });
        self::assertFalse($schema->hasColumn('authors', 'country'));

        $schema->create('drafts', static function (Blueprint $table): void {
            $table->id();
            $table->text('body');
        });
        $schema->rename('drafts', 'notes');
        self::assertTrue($schema->hasTable('notes'));
        $schema->dropIfExists('notes');
        $schema->dropIfExists('notes');
        self::assertFalse($schema->hasTable('notes'));
    }

    public function testMigratorStatusAndRollback(): void
    {
        $migrator = new Migrator($this->db, __DIR__ . '/../Fixtures/app/schema/changes');

        self::assertSame([], $migrator->pending());
        self::assertSame([1, 1, 1], array_column($migrator->status(), 'batch'));

        self::assertSame([
            '2026_01_03_000000_add_pages_to_books',
            '2026_01_02_000000_create_books',
            '2026_01_01_000000_create_authors',
        ], $migrator->rollback());
        self::assertFalse($this->db->schema()->hasTable('books'));
        self::assertCount(3, $migrator->pending());

        $migrator->migrate();
        self::assertTrue($this->db->schema()->hasColumn('books', 'pages'));
    }

    public function testQueriesPassedAroundStayIndependent(): void
    {
        $this->author();
        $this->author('Antal', 'antal@example.test');

        $all = $this->db->table('authors');
        $one = $all->where('name', 'Antal');

        self::assertSame(2, $all->count());
        self::assertSame(1, $one->count());
        self::assertInstanceOf(Query::class, $one);
    }
}
