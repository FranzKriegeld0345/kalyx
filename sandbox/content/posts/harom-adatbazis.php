<?php

return [
    'title' => 'Egy API, három adatbázis',
    'published' => '2026-12-21 01:00',
    'tags' => ['kalyx-db', 'tervezés'],
    'excerpt' => 'MySQL, PostgreSQL és SQLite ugyanazzal a query builderrel. A Mongo viszont külön csomagot kap, és ez szándékos.',
    'body' => <<<'HTML'
<p>Az első kérdés az volt, hány adatbázist értsen a <code>kalyx-db</code>. A válasz: annyit, amennyi ugyanazt a nyelvet beszéli. A MySQL, a PostgreSQL és az SQLite mind SQL-t beszél, csak más akcentussal.</p>
<h2>Az akcentus egy osztályban van</h2>
<p>Idézőjelek, <code>LIMIT</code>, upsert, az új sor azonosítója, oszloptípusok: minden, ami eltér, egy dialektus-osztályban él. A <code>boolean</code> MySQL-en <code>TINYINT(1)</code>, PostgreSQL-en <code>BOOLEAN</code>, SQLite-on <code>INTEGER</code>, a migráció mégis ugyanaz.</p>
<h2>Ugyanaz a teszt mindenhol</h2>
<p>Az integrációs tesztek egy közös osztályban vannak, és mindhárom adatbázison lefutnak. Ez az oldal is így működik: a gépemen SQLite-ból, a szerveren MySQL-ből olvas, és a kód nem tud róla.</p>
<h2>Miért nem Mongo?</h2>
<p>Mert az nem SQL. Egy közös query builder vagy csak a legkisebb közös részt tudná, vagy tele lenne kivételekkel. A Mongo saját csomagot kap, és csak a repository-minta lesz közös: a handler egy repository-t kér, és nem tudja, mi van mögötte.</p>
<h2>Biztonság, ami nem kapcsolható ki</h2>
<p>Érték csak bindingként megy, oszlopnevet a builder ellenőriz, kézzel írt SQL csak a <code>Raw</code> osztályon át kerülhet be. Egy <code>where</code> nélküli <code>delete()</code> pedig nem fut le, amíg ki nem mondod: <code>-&gt;everyRow()</code>.</p>
HTML,
];
