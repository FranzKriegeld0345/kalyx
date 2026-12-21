<?php

return [
    'title' => 'Biztonság, amit ki kell kapcsolni',
    'published' => '2026-12-21 08:00',
    'tags' => ['kalyx-security', 'biztonság'],
    'excerpt' => 'Session, CSRF, belépés, jogosultságok és rate limit. Mostantól hozzá is lehet szólni a bejegyzésekhez.',
    'body' => <<<'HTML'
<p>A <code>kalyx-security</code> alapelve egy mondat: ami véd, az alapból be van kapcsolva, és a kódban látszik, ha valaki kikapcsolja. Egy űrlaphoz nem kell eszedbe jutnia a CSRF-tokennek. Ha lemarad, a kérés 419-cel elakad.</p>
<h2>A session lusta</h2>
<p>Aki csak olvas, nem kap sütit. A session akkor jön létre, amikor tényleg el kell tárolni valamit, például a hozzászólás űrlapján. A tároló az azonosítót sem ismeri, csak a hash-ét: egy kiszivárgott mentéssel nem lehet belépni senki helyett.</p>
<h2>A szabály ott van, ahol a kód</h2>
<pre><code>#[Prefix('/naplo/admin'), SignedIn, Can('moderate', Comment::class)]
final readonly class JournalAdminHandler { … }

#[Post('/', name: 'save'), RateLimit(5, 600)]
public function save(…): View|ResponseInterface { … }</code></pre>
<p>Ezek az attribútumok a route middleware-ei lesznek, ezért a <code>kalyx routes</code> listájában is látszanak, akkor is, ha a route-ot kézzel vetted fel.</p>
<h2>Amit nem írtam újra</h2>
<p>A titkosítást. A jelszavakhoz, tokenekhez és aláírásokhoz a PHP beépített függvényei kellenek, a csomag csak összeköti őket.</p>
HTML,
];
