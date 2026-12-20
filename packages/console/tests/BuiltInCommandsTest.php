<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests;

use Kalyx\Console\Commands\AboutCommand;
use Kalyx\Console\Tests\Fixtures\Handlers\ShopHandler;
use Kalyx\Core\Application;
use Nyholm\Psr7\ServerRequest;

final class BuiltInCommandsTest extends ConsoleTestCase
{
    public function testRoutesAsJson(): void
    {
        $data = $this->json('routes --json');

        self::assertSame(AboutCommand::SCHEMA, $data['schema']);
        self::assertIsArray($data['routes']);
        self::assertCount(2, $data['routes']);
        self::assertIsArray($data['routes'][1]);
        self::assertSame('/product/{id:\d+}', $data['routes'][1]['path']);
        self::assertSame(ShopHandler::class, $data['routes'][1]['handler']);
        self::assertIsArray($data['routes'][1]['source']);
        self::assertIsString($data['routes'][1]['source']['file']);
        self::assertStringEndsWith('ShopHandler.php', $data['routes'][1]['source']['file']);
    }

    public function testRoutesTableAndFilter(): void
    {
        [, $output] = $this->kalyx('routes --filter=product');

        self::assertStringContainsString('ShopHandler::product', $output);
        self::assertStringNotContainsString('ShopHandler::home', $output);
        self::assertStringContainsString('1 route(s).', $output);
    }

    public function testConfigShowsKeysButNeverValues(): void
    {
        [$code, $output] = $this->kalyx('config');
        $data = $this->json('config --json');

        self::assertSame(0, $code);
        self::assertSame(['app.admins' => 'list', 'app.debug' => 'bool', 'app.key' => 'string', 'app.name' => 'string', 'app.url' => 'string'], $data['config']);
        self::assertStringNotContainsString('not-set', $output);
        self::assertStringNotContainsString('a@shop.test', $output);
    }

    public function testPaths(): void
    {
        $data = $this->json('paths --json');

        self::assertIsArray($data['paths']);
        self::assertIsString($data['paths']['commands']);
        self::assertSame($this->root . '/src/Commands', str_replace('\\', '/', $data['paths']['commands']));
    }

    public function testAbout(): void
    {
        $data = $this->json('about --json');

        self::assertSame(PHP_VERSION, $data['php']);
        self::assertSame(['debug' => false, 'routes_cached' => false, 'config_cached' => false], $data['environment']);
    }

    public function testGraphLinksRoutesHandlersAndDependencies(): void
    {
        $data = $this->json('graph --json');
        self::assertIsArray($data['edges']);

        $edges = [];

        foreach ($data['edges'] as $edge) {
            self::assertIsArray($edge);
            self::assertIsString($edge['from']);
            self::assertIsString($edge['type']);
            self::assertIsString($edge['to']);
            $edges[] = $edge['from'] . ' -' . $edge['type'] . '-> ' . $edge['to'];
        }

        self::assertContains('route:GET /product/{id:\d+} -handles-> action:' . ShopHandler::class . '::product', $edges);
        self::assertContains('action:' . ShopHandler::class . '::product -injects-> class:Kalyx\Core\Http\Responses', $edges);
        self::assertContains('route:GET / -uses-> class:Kalyx\Core\Http\Middleware\ErrorHandling', $edges);
        self::assertContains('command:greet -handles-> class:Kalyx\Console\Tests\Fixtures\Commands\GreetCommand', $edges);
        self::assertContains('class:Kalyx\Console\Tests\Fixtures\Commands\GreetCommand -injects-> class:Kalyx\Core\Config\Config', $edges);
    }

    public function testRouteCacheIsUsedByTheWebAndCanBeCleared(): void
    {
        [$code, $output] = $this->kalyx('route:cache');
        self::assertSame(0, $code, $output);
        self::assertStringContainsString('2 route(s) cached', $output);
        self::assertFileExists($this->root . '/runtime/cache/routes.php');

        // Requests now use the cache, even when the route file is gone.
        unlink($this->root . '/paths/web.php');
        $app = Application::create($this->root, [], []);
        $response = $app->handle(new ServerRequest('GET', 'https://shop.test/product/9'));
        self::assertSame('product 9', (string) $response->getBody());

        $about = $this->json('about --json');
        self::assertIsArray($about['environment']);
        self::assertTrue($about['environment']['routes_cached']);

        [, $output] = $this->kalyx('route:clear');
        self::assertStringContainsString('Route cache removed.', $output);
        self::assertFileDoesNotExist($this->root . '/runtime/cache/routes.php');
    }

    public function testConfigCacheFreezesTheEnvironment(): void
    {
        [$code, $output] = $this->kalyx('config:cache', ['APP_KEY' => 'from-env']);
        self::assertSame(0, $code, $output);

        // A different environment no longer matters: the cached values win.
        $app = Application::create($this->root, [], ['APP_KEY' => 'changed']);
        self::assertSame('from-env', $app->container->make(\Kalyx\Core\Config\Config::class)->string('app.key'));

        [, $output] = $this->kalyx('config:clear');
        self::assertStringContainsString('Configuration cache removed.', $output);
    }

    public function testCacheClearEmptiesTheCacheFolder(): void
    {
        $this->kalyx('route:cache');
        mkdir($this->root . '/runtime/cache/views', 0777, true);
        file_put_contents($this->root . '/runtime/cache/views/a.php', '<?php');
        file_put_contents($this->root . '/runtime/cache/.gitignore', '*');

        [$code, $output] = $this->kalyx('cache:clear');

        self::assertSame(0, $code);
        self::assertStringContainsString('2 cached file(s) removed.', $output);
        self::assertSame(['.gitignore'], array_values(array_diff((array) scandir($this->root . '/runtime/cache'), ['.', '..'])));
    }

    public function testMakeHandlerUsesTheApplicationNamespace(): void
    {
        [$code, $output] = $this->kalyx('make:handler Admin/Vod');
        $file = $this->root . '/src/Handlers/Admin/VodHandler.php';

        self::assertSame(0, $code, $output);
        self::assertStringContainsString('Created src/Handlers/Admin/VodHandler.php', $output);
        $source = (string) file_get_contents($file);
        self::assertStringContainsString('namespace Shop\Handlers\Admin;', $source);
        self::assertStringContainsString('final readonly class VodHandler', $source);
        self::assertStringContainsString("#[Get('/vod', name: 'vod')]", $source);
        self::assertSame(0, self::lint($file));
    }

    public function testMakeRefusesToOverwriteWithoutForce(): void
    {
        $this->kalyx('make:layer RequireLogin');
        [$code, $output] = $this->kalyx('make:layer RequireLogin');

        self::assertSame(1, $code);
        self::assertStringContainsString('src/Layers/RequireLogin.php already exists. Use --force', $output);
        self::assertSame(0, $this->kalyx('make:layer RequireLogin --force')[0]);
        self::assertSame(0, self::lint($this->root . '/src/Layers/RequireLogin.php'));
    }

    public function testMakeCommandWritesAWorkingCommand(): void
    {
        [$code, $output] = $this->kalyx(['make:command', 'SendNotifications', '--command=shop:notify', "--description=Send what's due"]);
        $file = $this->root . '/src/Commands/SendNotificationsCommand.php';

        self::assertSame(0, $code, $output);
        $source = (string) file_get_contents($file);
        self::assertStringContainsString("#[Command('shop:notify', 'Send what\\'s due')]", $source);
        self::assertSame(0, self::lint($file));
    }

    public function testMakeComponent(): void
    {
        self::assertSame(0, $this->kalyx('make:component vod-card')[0]);
        self::assertFileExists($this->root . '/screens/components/vod-card.php');
    }

    public function testInvalidNamesAreRefused(): void
    {
        foreach (['make:handler ../Evil', 'make:handler vod', 'make:component ../x', 'make:component VodCard', 'make:command Ok --command=Bad!'] as $command) {
            [$code, $output] = $this->kalyx($command);
            self::assertSame(1, $code, $command . ': ' . $output);
            self::assertStringContainsString('is not a valid', $output, $command);
        }

        self::assertDirectoryDoesNotExist($this->root . '/src');
        self::assertDirectoryDoesNotExist($this->root . '/screens');
    }

    private static function lint(string $file): int
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $lines, $code);

        return $code;
    }
}
