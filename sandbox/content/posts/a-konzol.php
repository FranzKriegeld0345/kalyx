<?php

return [
    'title' => 'A konzol: egy parancs egy osztály',
    'published' => '2026-12-21 00:45',
    'tags' => ['kalyx-console', 'kalyx'],
    'excerpt' => 'Attribútum az osztályon, paraméterek az __invoke()-ban. Ami ebből kimarad, az a sablonkód.',
    'body' => <<<'HTML'
<p>A <code>kalyx</code> parancssor alatt a Symfony Console fut, de a parancsok ebből semmit nem látnak. Egy parancs egy osztály, rajta egy attribútummal:</p>
<pre><code>#[Command('journal:stats', 'A napló számai')]
final readonly class JournalStatsCommand
{
    public function __invoke(Output $output, bool $json = false): void { … }
}</code></pre>
<h2>A paraméter maga a leírás</h2>
<p>Ami alapérték nélküli paraméter, az kötelező argumentum. Ami alapértékes, az opció, a <code>bool</code> kapcsoló, a tömb ismételhető opció. A típus nem csak dísz: a <code>--times=sok</code> még a parancs előtt elakad, olvasható hibaüzenettel.</p>
<h2>A kimenet nem formáz</h2>
<p>A Symfony a <code>&lt;error&gt;</code>-szerű tageket színekké alakítja. Ha egy felhasználónév véletlenül ilyen, a kimenet összekeveredik. A Kalyx <code>Output</code>-ja ezért mindent betű szerint ír ki.</p>
<h2>Ami magától megvan</h2>
<p><code>routes</code>, <code>graph</code>, <code>config</code>, cache-ek és generátorok. A <code>config</code> parancs csak kulcsokat és típusokat mutat, értéket soha: a beállításokban jelszavak is vannak.</p>
HTML,
];
