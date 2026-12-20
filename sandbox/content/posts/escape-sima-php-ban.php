<?php

return [
    'title' => 'Automatikus escape, sablonnyelv nélkül',
    'published' => '2026-12-20 23:00',
    'tags' => ['kalyx-view', 'biztonság'],
    'excerpt' => 'Sima PHP-sablonok, amelyekben a <?= ?> magától escape-el. Egyetlen apró átalakítással, ami nem változtat a sorszámokon.',
    'body' => <<<'HTML'
<p>A sablonok sima PHP-fájlok. Ez jó, mert minden szerkesztő érti őket, és nincs mit megtanulni. Rossz viszont, mert a <code>&lt;?= $title ?&gt;</code> alapból nyersen ír ki, és egy elfelejtett escape XSS-hiba.</p>
<p>A megoldás egy nagyon kicsi lépés a sablon futtatása előtt: a <code>&lt;?= kifejezés ?&gt;</code> mindenhol <code>&lt;?= $this-&gt;escape(kifejezés) ?&gt;</code> lesz. Semmi más nem változik, a sorszámok sem, így egy hibaüzenet pontosan a sablon sorára mutat.</p>
<p>Nyers HTML csak látható hívással kerül ki: <code>&lt;?= $raw($html) ?&gt;</code>. Ennek a bejegyzésnek a szövege is így jelenik meg, mert én írtam, és megbízom benne. A címe és a kivonata viszont escape-elve megy ki, ezért látszik a fenti kivonatban a <code>&lt;?= ?&gt;</code> szövegként.</p>
<p>A layoutok, a szekciók és a komponensek ugyanígy működnek: egy komponens csak azt látja, amit átadsz neki.</p>
HTML,
];
