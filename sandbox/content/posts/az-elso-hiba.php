<?php

return [
    'title' => 'Az első hiba, amit a tesztoldal talált',
    'published' => '2026-12-21 00:30',
    'tags' => ['kalyx-core', 'hibák'],
    'excerpt' => 'Egy perjel egy route-paraméterben. A unit tesztek nem fogták meg, a tesztoldal első betöltése igen.',
    'body' => <<<'HTML'
<p>A tesztoldal első változatában volt egy link, ami szándékosan HTML-t tett egy route-paraméterbe, hogy látszódjon az escape: <code>&lt;script&gt;alert(1)&lt;/script&gt;</code>. A főoldal erre 500-as hibát adott.</p>
<p>Az URL-építés a paraméter nyers értékét ellenőrizte a minta ellen. A <code>{name}</code> alapmintája <code>[^/]+</code>, a <code>&lt;/script&gt;</code>-ben pedig van perjel. Csakhogy a kérés útvonalában ez már <code>%2F</code>-ként érkezik, és a router illesztése ezt a kódolt formát látja.</p>
<p>A javítás egy sor: az URL-építő is a kódolt értéket ellenőrzi. Mellé került egy teszt, ami oda-vissza végigviszi az értéket: URL-ből paraméter, paraméterből URL.</p>
<p>A tanulság: a unit tesztek azt ellenőrzik, amire gondoltam. Egy valódi oldal azt is, amire nem.</p>
HTML,
];
