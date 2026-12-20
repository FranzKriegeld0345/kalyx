<?php

declare(strict_types=1);

namespace Kalyx\View\Tests\Fixtures\Handlers;

use Kalyx\Core\Http\Exception\Forbidden;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\View\View;

final class VodHandler
{
    #[Get('/vod/{id:\d+}', name: 'vod.show')]
    public function show(int $id): View
    {
        return new View('vod/show', [
            'title' => 'Caminandes <3',
            'vod' => ['id' => $id, 'title' => '<script>alert(1)</script>', 'category' => 'Animáció'],
        ]);
    }

    #[Get('/created')]
    public function created(): View
    {
        return new View('partials/plain', ['text' => 'made'], 201, ['X-Extra' => 'yes']);
    }

    #[Get('/secret')]
    public function secret(): View
    {
        throw new Forbidden();
    }
}
