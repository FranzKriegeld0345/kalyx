<?php

return [
    'title' => 'A mag: kérésből válasz, kevés kóddal',
    'published' => '2026-12-20 20:30',
    'tags' => ['kalyx-core', 'kalyx'],
    'excerpt' => 'Kernel, router, middleware-lánc és konténer – nagyjából kétezer sorban, PSR-szabványokra építve.',
    'body' => <<<'HTML'
<p>A <code>kalyx-core</code> egyetlen dolgot csinál: egy kérésből választ készít. A <code>public/index.php</code> egy sor, a többi a kernel dolga.</p>
<pre><code>Application::create(dirname(__DIR__), [ViewProvider::class])-&gt;run();</code></pre>
<h2>Route-ok attribútummal</h2>
<p>Egy handler metódusán egy <code>#[Get('/naplo/{slug}')]</code> attribútum mondja meg, melyik URL tartozik hozzá. A paraméterek a metódus paraméterei, típussal: ha a metódus <code>int $id</code>-t vár, a <code>"42"</code>-ből <code>42</code> lesz.</p>
<h2>Minden regisztráció tudja, honnan jött</h2>
<p>Minden route és minden konténer-binding megjegyzi a fájlt és a sort, ahol létrejött. Most ez csak egy tömb a memóriában, később ebből lesz a <code>kalyx graph</code> és egy VS Code-bővítmény „ugrás a definícióhoz” funkciója.</p>
<h2>Biztonság alapból</h2>
<p>Minden válasz kap egy kérésazonosítót, egy szigorú Content-Security-Policyt és a szokásos biztonsági fejléceket. Ez az oldal sem használ inline stílust vagy scriptet, mert a CSP nem engedné.</p>
HTML,
];
