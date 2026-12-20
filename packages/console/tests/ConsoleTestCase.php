<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests;

use Kalyx\Console\Console;
use Kalyx\Console\ConsoleProvider;
use Kalyx\Core\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Runs commands against a fresh copy of Fixtures/app, so caches and generated files
 * never touch the fixture itself.
 */
abstract class ConsoleTestCase extends TestCase
{
    protected string $root;

    protected function setUp(): void
    {
        $this->root = str_replace('\\', '/', sys_get_temp_dir()) . '/kalyx-console-' . bin2hex(random_bytes(4));
        self::copy(__DIR__ . '/Fixtures/app', $this->root);
    }

    protected function tearDown(): void
    {
        self::remove($this->root);
    }

    /**
     * @param string|list<string> $command A command line split on spaces, or the arguments one by one.
     * @param array<string, string> $environment
     * @return array{0: int, 1: string} Exit code and output, with \n line endings.
     */
    protected function kalyx(string|array $command, array $environment = []): array
    {
        $app = Application::create($this->root, [ConsoleProvider::class], $environment);
        $output = new BufferedOutput();
        $arguments = is_array($command) ? $command : explode(' ', $command);
        $code = Console::for($app)->run(['kalyx', ...$arguments], $output);

        return [$code, str_replace("\r\n", "\n", $output->fetch())];
    }

    /**
     * @return array<mixed>
     */
    protected function json(string $command): array
    {
        [$code, $output] = $this->kalyx($command);
        self::assertSame(0, $code, $output);

        $data = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    private static function copy(string $from, string $to): void
    {
        mkdir($to, 0777, true);

        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        ) as $item) {
            \assert($item instanceof \SplFileInfo);
            $target = $to . substr($item->getPathname(), strlen($from));
            $item->isDir() ? @mkdir($target, 0777, true) : copy($item->getPathname(), $target);
        }
    }

    private static function remove(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            \assert($item instanceof \SplFileInfo);
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($directory);
    }
}
