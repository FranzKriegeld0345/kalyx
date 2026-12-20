<?php $this->layout('layouts/app') ?>
<section class="hero">
    <p class="eyebrow">Tesztoldal</p>
    <h1>Kicsi PHP framework,<br>varázslat nélkül.</h1>
    <p class="lead">Ez az oldal a Kalyx aktuális állapotán fut. Minden oldal egy-egy részt próbál ki: route-okat, sablonokat, hibakezelést.</p>
    <p><a class="button" href="<?= $this->url('journal.index') ?>">Egy valódi oldal a Kalyxon: a napló →</a></p>
</section>

<h2>Csomagok</h2>
<div class="grid">
<?php foreach ($packages as $package): ?>
    <?= $this->component('card', $package) ?>
<?php endforeach ?>
</div>

<h2>Kipróbálható</h2>
<ul class="links">
    <li><a href="<?= $this->url('demo.views') ?>">Sablonok: minden kalyx-view funkció egy oldalon</a></li>
    <li><a href="<?= $this->url('demo.hello', ['name' => '<script>alert(1)</script>']) ?>">Escape: route-paraméter HTML-lel</a></li>
    <li><a href="<?= $this->url('demo.vod', ['id' => 42]) ?>">Típusos paraméter (int)</a> – JSON</li>
    <li><a href="<?= $this->url('demo.request', ['q' => 'teszt']) ?>">A kérés adatai</a> – JSON, kérésazonosítóval</li>
    <li><a href="<?= $this->url('routes') ?>">Route-tábla</a> és <a href="<?= $this->url('routes.json') ?>">JSON-ban</a></li>
    <li><a href="<?= $this->url('demo.forbidden') ?>">403</a>, <a href="/nincs-ilyen-oldal">404</a>, <a href="<?= $this->url('demo.error') ?>">500</a> hibaoldal</li>
</ul>
