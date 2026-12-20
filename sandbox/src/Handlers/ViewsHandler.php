<?php

declare(strict_types=1);

namespace App\Handlers;

use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\View\View;

/**
 * One page that uses every kalyx-view feature.
 */
final class ViewsHandler
{
    #[Get('/demo/views', name: 'demo.views')]
    public function index(): View
    {
        return new View('views', [
            'title' => 'Sablonok <kalyx-view>',
            'vod' => [
                'id' => 42,
                'title' => 'Caminandes: <b>Llamigos</b> & "barátok"',
                'category' => 'Animáció',
            ],
            'categories' => ['Animáció', 'Dokumentum', 'Előzetes', 'Stream'],
            'trustedHtml' => '<mark>ezt a kód állította elő, megbízható</mark>',
        ]);
    }
}
