<?php

declare(strict_types=1);

namespace Kalyx\Db\Tests;

use Kalyx\Console\Console;
use Kalyx\Console\ConsoleProvider;
use Kalyx\Core\Application;
use Kalyx\Db\Database;
use Kalyx\Db\DbProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * The db commands, run through `kalyx` on a copy of Fixtures/app with an SQLite file.
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class CommandsTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = str_replace('\\', '/', sys_get_temp_dir()) . '/kalyx-db-' . bin2hex(random_bytes(4));

        foreach (['settings', 'schema/changes', 'schema/seeds', 'public', 'runtime'] as $directory) {
            mkdir($this->root . '/' . $directory, 0777, true);

            foreach (glob(__DIR__ . '/Fixtures/app/' . $directory . '/*.php') ?: [] as $file) {
                copy($file, $this->root . '/' . $directory . '/' . basename($file));
            }
        }
    }

    protected function tearDown(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            \assert($item instanceof \SplFileInfo);
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($this->root);
    }

    /**
     * @param list<string> $arguments
     * @return array{0: int, 1: string}
     */
    private function kalyx(array $arguments, bool $debug = true): array
    {
        $app = $this->app($debug);
        $output = new BufferedOutput();
        $code = Console::for($app)->run(['kalyx', ...$arguments], $output);

        // Release the SQLite file so the folder can be removed.
        $app->container->make(Database::class)->connection()->disconnect();

        return [$code, str_replace("\r\n", "\n", $output->fetch())];
    }

    private function app(bool $debug = true): Application
    {
        return Application::create($this->root, [ConsoleProvider::class, DbProvider::class], ['APP_DEBUG' => $debug ? 'true' : 'false']);
    }

    public function testMigrateStatusRollback(): void
    {
        [$code, $output] = $this->kalyx(['migrate']);
        self::assertSame(0, $code, $output);
        self::assertStringContainsString("Migrated: 2026_01_01_000000_create_authors\nMigrated: 2026_01_02_000000_create_books\n", $output);

        self::assertStringContainsString('Nothing to migrate.', $this->kalyx(['migrate'])[1]);

        [, $output] = $this->kalyx(['migrate:status', '--json']);
        $status = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($status);
        self::assertIsArray($status['migrations']);
        self::assertSame([1, 1, 1], array_column($status['migrations'], 'batch'));

        [, $output] = $this->kalyx(['migrate:rollback']);
        self::assertStringContainsString('Rolled back: 2026_01_03_000000_add_pages_to_books', $output);
        self::assertStringContainsString('pending', $this->kalyx(['migrate:status'])[1]);
    }

    public function testDataCommandsNeedForceWhenDebugIsOff(): void
    {
        foreach ([['migrate'], ['migrate:rollback'], ['db:seed']] as $command) {
            [$code, $output] = $this->kalyx($command, debug: false);
            self::assertSame(1, $code, implode(' ', $command));
            self::assertStringContainsString('Add --force', $output);
        }

        self::assertSame(0, $this->kalyx(['migrate', '--force'], debug: false)[0]);
    }

    public function testSeedsAreRepeatable(): void
    {
        $this->kalyx(['migrate']);
        $this->kalyx(['db:seed']);
        [$code, $output] = $this->kalyx(['db:seed', '--only=01_authors']);

        self::assertSame(0, $code, $output);
        self::assertStringContainsString('Seeded: 01_authors', $output);

        $db = $this->app()->container->make(Database::class);
        self::assertSame(2, $db->table('authors')->count());
        $db->connection()->disconnect();
    }

    public function testDbShowsTheConnectionWithoutThePassword(): void
    {
        $this->kalyx(['migrate']);
        [$code, $output] = $this->kalyx(['db', '--json']);
        $data = json_decode($output, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(0, $code);
        self::assertIsArray($data);
        self::assertIsArray($data['connection']);
        self::assertSame('sqlite', $data['connection']['driver']);
        self::assertArrayNotHasKey('password', $data['connection']);
        self::assertSame(['authors', 'books', 'kalyx_migrations'], array_column(\is_array($data['tables']) ? $data['tables'] : [], 'name'));
    }

    public function testMakeMigration(): void
    {
        [$code, $output] = $this->kalyx(['make:migration', 'create_tags']);
        self::assertSame(0, $code, $output);

        $files = glob($this->root . '/schema/changes/*_create_tags.php') ?: [];
        self::assertCount(1, $files);
        self::assertMatchesRegularExpression('/\d{4}_\d{2}_\d{2}_\d{6}_create_tags\.php$/', $files[0]);
        self::assertStringContainsString("\$schema->create('tags'", (string) file_get_contents($files[0]));

        [$code, $output] = $this->kalyx(['migrate']);
        self::assertSame(0, $code, $output);
        self::assertStringContainsString('_create_tags', $output);

        [$code, $output] = $this->kalyx(['make:migration', 'create_tags']);
        self::assertSame(1, $code);
        self::assertStringContainsString('already exists', $output);

        [$code, $output] = $this->kalyx(['make:migration', 'Bad-Name']);
        self::assertSame(1, $code);
        self::assertStringContainsString('not a valid migration name', $output);
    }
}
