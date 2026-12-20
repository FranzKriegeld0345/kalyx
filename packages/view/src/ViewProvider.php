<?php

declare(strict_types=1);

namespace Kalyx\View;

use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;
use Kalyx\Core\Http\Error\ErrorRenderer;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\ResultConverters;
use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Core\Paths;

/**
 * Registers the view renderer, lets handlers return View objects, and switches error pages
 * to screens/errors/. Add it to Application::create(…, [ViewProvider::class]).
 */
final class ViewProvider implements ServiceProvider
{
    public function register(Container $container): void
    {
        $container->bind(ViewRenderer::class, static fn (Container $c): ViewRenderer => new ViewRenderer(
            $c->make(Paths::class),
            static fn (): Urls => $c->make(Urls::class),
            $c->make(Paths::class)->cache('views'),
        ));

        $container->bind(ErrorRenderer::class, ViewErrorRenderer::class);

        $container->make(ResultConverters::class)->add(new ViewConverter(
            static fn (): ViewRenderer => $container->make(ViewRenderer::class),
            $container->make(Responses::class),
        ));
    }
}
