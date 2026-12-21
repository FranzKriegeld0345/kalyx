<?php $this->layout('layouts/journal', ['description' => 'Ki írja ezt a naplót, és hogyan készült az oldal.']) ?>
<article class="post">
    <header class="post__header">
        <h1>Rólam és az oldalról</h1>
    </header>
    <div class="prose">
        <p>Bakos Bence vagyok. Weboldalakat és szervereket építek, ezt a naplót pedig azért írom, hogy nyoma legyen, miért úgy épül a Kalyx, ahogy.</p>
        <p>A Kalyx egy kicsi, moduláris PHP framework, ami a <a href="https://vods.bencebakos.hu">VODS</a> kódjából nő ki. Bárki használhatja, de senkinek nem ígérek semmit: ez egy hobbiprojekt, amit élvezek.</p>

        <h2>Hogyan készült ez az oldal?</h2>
        <p>Az oldal a Kalyx minden eddigi modulját használja, ezért egyben a framework tesztje is.</p>
        <ul>
            <li><strong>kalyx-core</strong>: a route-ok attribútumok a handler metódusain (<code>#[Get('/naplo/{slug}')]</code>), a paraméterek típussal érkeznek. Egy saját middleware minden válaszhoz <code>Server-Timing</code> fejlécet tesz: a böngésző fejlesztői eszközeiben látszik, mennyi ideig tartott a kérés és ebből mennyi volt az adatbázis. A <a href="<?= $this->url('api.journal.index') ?>">JSON API</a> ugyanazt a repository-t használja, mint a HTML-oldalak.</li>
            <li><strong>kalyx-view</strong>: sima PHP-sablonok automatikus escape-pel, layouttal, szekciókkal és komponensekkel (bejegyzéskártya, lapozó). A főoldal oldalsávja egy fragment cache-ből jön, legfeljebb percenként renderelődik újra.</li>
            <li><strong>kalyx-db</strong>: a bejegyzések a szerveren MySQL-ben vannak, a gépemen SQLite-ban, ugyanazzal a kóddal. Lapozás, keresés (<code>whereContains</code>), címkék egy lekérdezéssel, kapcsolódó bejegyzések közös címkék szerint, olvasásszámláló (<code>increment</code>). Az időzített bejegyzések a megjelenésük idejéig rejtve maradnak.</li>
            <li><strong>kalyx-security</strong>: a hozzászólások űrlapját CSRF-token, rate limit és egy aláírt időbélyeg védi, a moderálás belépéshez és egy policy-osztályhoz kötött. Aki csak olvas, nem kap sütit.</li>
            <li><strong>kalyx-console</strong>: deploykor a <code>kalyx migrate</code> és a <code>kalyx db:seed</code> frissíti az adatbázist, a <code>kalyx route:cache</code> a route-táblát. Új bejegyzést a <code>kalyx journal:new</code> kezd el, a <code>kalyx journal:stats</code> pedig a számokat mutatja.</li>
        </ul>
        <p>A bejegyzések szövegét fájlokban írom (<code>content/posts</code>), a seed ezekből tölti fel az adatbázist. Így a szöveg verziókezelt marad, az oldal mégis adatbázisból olvas.</p>
    </div>
</article>
