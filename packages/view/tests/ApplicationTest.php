<?php

declare(strict_types=1);

namespace Kalyx\View\Tests;

use Kalyx\Core\Application;
use Kalyx\View\ViewProvider;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ApplicationTest extends TestCase
{
    /**
     * @param array<string, string> $headers
     */
    private function request(string $path, array $headers = []): ResponseInterface
    {
        $app = Application::create(__DIR__ . '/Fixtures/app', [ViewProvider::class], []);

        return $app->handle(new ServerRequest('GET', 'https://vods.test' . $path, $headers));
    }

    public function testHandlersCanReturnViews(): void
    {
        $response = $this->request('/vod/7');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('<h1>&lt;script&gt;alert(1)&lt;/script&gt;</h1>', (string) $response->getBody());
        self::assertStringContainsString('href="https://vods.test/vod/7?t=30"', (string) $response->getBody());
    }

    public function testViewStatusAndHeadersReachTheResponse(): void
    {
        $response = $this->request('/created');

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('yes', $response->getHeaderLine('X-Extra'));
        self::assertSame('<p>made</p>', trim((string) $response->getBody()));
    }

    public function testErrorPagesComeFromScreens(): void
    {
        $response = $this->request('/nowhere');
        $body = (string) $response->getBody();

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('<title>Nincs ilyen oldal</title>', $body);
        self::assertStringContainsString('<h1>404 – nincs ilyen oldal</h1>', $body);
        self::assertMatchesRegularExpression('~<p class="path">/[^<]*</p>~', $body);
        self::assertStringContainsString($response->getHeaderLine('X-Request-Id'), $body);
    }

    public function testOtherStatusesUseTheDefaultErrorTemplate(): void
    {
        $response = $this->request('/secret');

        self::assertSame(403, $response->getStatusCode());
        self::assertStringContainsString('<h1>Hiba: 403</h1>', (string) $response->getBody());
        self::assertStringNotContainsString('<pre>', (string) $response->getBody(), 'no details without debug');
    }

    public function testJsonRequestsStillGetJsonErrors(): void
    {
        $response = $this->request('/nowhere', ['Accept' => 'application/json']);

        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }
}
