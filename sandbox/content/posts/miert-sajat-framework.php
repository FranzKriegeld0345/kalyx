<?php

return [
    'title' => 'Miért írok saját PHP frameworköt?',
    'published' => '2026-12-20 18:00',
    'tags' => ['tervezés', 'kalyx'],
    'excerpt' => 'Nem azért, mert a Laravel rossz. Azért, mert szeretném érteni minden darabját annak, amin a saját oldalaim futnak.',
    'body' => <<<'HTML'
<p>A VODS évek óta sima PHP-fájlokból áll: minden oldal egy <code>.php</code>, közös <code>includes/</code> mappával. Működik, de minden új funkciónál újra kitalálom ugyanazt: hol legyen a CSRF-ellenőrzés, hogyan jusson el egy beállítás oda, ahol kell, mi történjen egy hibánál.</p>
<p>A Kalyx ebből a kódból nő ki. A cél nem egy új Laravel, hanem egy kicsi mag, ami pontosan annyit tud, amennyit egy valódi oldal használ, és amiben semmi nem történik a háttérben úgy, hogy ne lehetne egy kattintással megtalálni.</p>
<h2>Három szabály</h2>
<ul>
<li><strong>Nincs varázslat.</strong> Nincs facade, nincs globális <code>app()</code>, nincs <code>__get</code>. Ami egy osztálynak kell, azt a konstruktorában kéri el.</li>
<li><strong>Biztonságos alapértelmezések.</strong> Az escape, a biztonsági fejlécek és a hibaoldalak alapból be vannak kapcsolva. Kikapcsolni kell őket, nem bekapcsolni.</li>
<li><strong>Egy valódi oldal az első felhasználó.</strong> Egy rész akkor kész, amikor a VODS-ban működik.</li>
</ul>
<p>Ez a napló is a Kalyxon fut. Ha valami eltörik, itt fog először kiderülni.</p>
HTML,
];
