<?php

declare(strict_types=1);

namespace Kalyx\View\Tests;

use Kalyx\Core\Http\Routing\Router;
use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Core\Paths;
use Kalyx\View\Tests\Fixtures\Handlers\VodHandler;
use Kalyx\View\TemplateError;
use Kalyx\View\View;
use Kalyx\View\ViewRenderer;
use PHPUnit\Framework\TestCase;

final class RendererTest extends TestCase
{
    private string $cache;

    private ViewRenderer $views;

    protected function setUp(): void
    {
        $this->cache = sys_get_temp_dir() . '/kalyx-view-' . bin2hex(random_bytes(4));
        $router = new Router();
        $router->handlers(VodHandler::class);

        $this->views = new ViewRenderer(
            new Paths(__DIR__ . '/Fixtures/app'),
            static fn (): Urls => new Urls($router, 'https://vods.test'),
            $this->cache,
        );
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->cache)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->cache, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            assert($file instanceof \SplFileInfo);
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->cache);
    }

    private function show(): string
    {
        return $this->views->render(new View('vod/show', [
            'title' => 'Caminandes <3',
            'vod' => ['id' => 5, 'title' => '<script>alert(1)</script>', 'category' => 'Animáció'],
        ]));
    }

    public function testOutputIsEscapedByDefault(): void
    {
        $html = $this->show();

        self::assertStringContainsString('<h1>&lt;script&gt;alert(1)&lt;/script&gt;</h1>', $html);
        self::assertStringContainsString('<title>Caminandes &lt;3</title>', $html);
        self::assertStringNotContainsString('<script>alert(1)', $html);
    }

    public function testRawIsAVisibleOptIn(): void
    {
        self::assertStringContainsString('<em>trusted</em>', $this->show());
    }

    public function testNestedLayoutsAndSections(): void
    {
        $html = $this->show();

        self::assertStringStartsWith('<!DOCTYPE html>', $html);
        self::assertStringContainsString('<meta name="vod" content="5">', $html);
        self::assertMatchesRegularExpression('~<body>\s*<header>Caminandes &lt;3</header>\s*<main>.*<h1>~s', $html);
    }

    public function testComponentsSeeOnlyTheirProps(): void
    {
        $html = $this->show();

        self::assertStringContainsString('<a href="https://vods.test/vod/5?t=30">&lt;script&gt;', $html);
        self::assertStringContainsString('<span>Animáció</span>', $html);
        self::assertStringContainsString('<span>isolated</span>', $html);
    }

    public function testJsonIsSafeInsideScript(): void
    {
        self::assertStringContainsString(
            'window.vod = {"id":5,"title":"\u003Cscript\u003Ealert(1)\u003C\/script\u003E","category":"Animáció"};',
            $this->show(),
        );
    }

    public function testAssetsGetAVersionHash(): void
    {
        $hash = substr((string) md5_file(__DIR__ . '/Fixtures/app/public/css/app.css'), 0, 10);

        self::assertStringContainsString('href="https://vods.test/css/app.css?v=' . $hash . '"', $this->show());
    }

    public function testTemplatesAreRecompiledWhenTheSourceChanges(): void
    {
        $this->show();
        $compiled = glob($this->cache . '/*.php') ?: [];

        self::assertCount(4, $compiled);

        // Older than any source file, however old the checkout is.
        foreach ($compiled as $file) {
            touch($file, 86400);
        }

        $this->show();
        clearstatcache();

        foreach ($compiled as $file) {
            self::assertGreaterThan(time() - 60, filemtime($file));
        }
    }

    public function testFragmentsAreCached(): void
    {
        self::assertSame('<b>one</b>', trim($this->views->render(new View('fragment', ['value' => 'one']))));
        self::assertSame('<b>one</b>', trim($this->views->render(new View('fragment', ['value' => 'two']))));
    }

    public function testMissingTemplatesNameTheFile(): void
    {
        $this->expectException(TemplateError::class);
        $this->expectExceptionMessage('Template "vod/nope" not found');

        $this->views->render(new View('vod/nope'));
    }

    public function testNamesCannotLeaveTheScreensFolder(): void
    {
        $this->expectException(TemplateError::class);

        $this->views->render(new View('../settings/app'));
    }

    public function testUnclosedSectionsAreReported(): void
    {
        $level = ob_get_level();

        try {
            $this->views->render(new View('bad/unclosed'));
            self::fail('Expected a TemplateError');
        } catch (TemplateError $error) {
            self::assertStringContainsString('"head" was started but never ended', $error->getMessage());
        }

        self::assertSame($level, ob_get_level());
    }

    public function testExceptionsLeaveNoOpenBuffers(): void
    {
        $level = ob_get_level();

        try {
            $this->views->render(new View('bad/throws'));
            self::fail('Expected an exception');
        } catch (\RuntimeException $error) {
            self::assertSame('boom inside template', $error->getMessage());
        }

        self::assertSame($level, ob_get_level());
    }

    public function testArraysCannotBePrinted(): void
    {
        $this->expectException(TemplateError::class);
        $this->expectExceptionMessage('Cannot print array');

        $this->views->render(new View('bad/array', ['items' => [1, 2]]));
    }

    public function testLayoutLoopsAreDetected(): void
    {
        $this->expectException(TemplateError::class);
        $this->expectExceptionMessage('Layout loop');

        $this->views->render(new View('bad/loop'));
    }

    public function testReservedDataNamesAreRejected(): void
    {
        $this->expectException(TemplateError::class);

        $this->views->render(new View('partials/plain', ['raw' => 'x', 'text' => 'y']));
    }

    public function testExists(): void
    {
        self::assertTrue($this->views->exists('errors/404'));
        self::assertFalse($this->views->exists('errors/500'));
        self::assertFalse($this->views->exists('../x'));
    }
}
