<?php $this->layout('layouts/app') ?>

<?php $this->start('head') ?>
<meta property="og:title" content="<?= $vod['title'] ?>">
<?php $this->end() ?>

<?php $this->start('aside') ?>
<p>Ez a doboz egy <code>aside</code> szekció: a <code>views.php</code> tölti ki, a layout teszi a helyére.</p>
<?php $this->end() ?>

<section class="hero hero--small">
    <p class="eyebrow">kalyx-view</p>
    <h1>Sablonok</h1>
    <p class="lead">Minden, amit a nézetréteg tud, egy oldalon. A sablon sima PHP, a <code>&lt;?= ?&gt;</code> magától escape-el.</p>
</section>

<h2>Escape és nyers HTML</h2>
<div class="demo">
    <div class="demo__code"><code>&lt;?= $vod['title'] ?&gt;</code></div>
    <div class="demo__out"><?= $vod['title'] ?></div>
    <div class="demo__code"><code>&lt;?= $raw($trustedHtml) ?&gt;</code></div>
    <div class="demo__out"><?= $raw($trustedHtml) ?></div>
</div>
<p class="note">Az első sorban a <code>&lt;b&gt;</code> szövegként jelenik meg. A böngésző lapforrásában a <code>&lt;head&gt;</code>-ben az <code>og:title</code> is escape-elt.</p>

<h2>Komponens</h2>
<p class="note"><code>$this-&gt;component('card', [...])</code>: a komponens csak a saját propjait látja.</p>
<div class="grid">
    <?= $this->component('card', ['name' => 'components/card.php', 'what' => $vod['title'], 'status' => 'kész']) ?>
    <?= $this->component('card', ['name' => 'még egy példány', 'what' => 'Ugyanaz a fájl, más adattal.', 'status' => 'tervben']) ?>
</div>

<h2>Include</h2>
<?= $this->include('partials/categories', ['categories' => $categories]) ?>

<h2>Cache-elt részlet</h2>
<p class="note"><code>$this-&gt;cached('views-demo-clock', 30, fn)</code>: az idő 30 másodpercig nem változik, akárhányszor töltöd újra.</p>
<?php $this->cached('views-demo-clock', 30, function (): void { ?>
    <p class="clock">Generálva: <strong><?= date('H:i:s') ?></strong></p>
<?php }) ?>
<p class="note">Most: <?= date('H:i:s') ?></p>

<h2>URL-ek és assetek</h2>
<div class="demo">
    <div class="demo__code"><code>$this-&gt;url('demo.vod', ['id' =&gt; 42])</code></div>
    <div class="demo__out"><a href="<?= $this->url('demo.vod', ['id' => $vod['id']]) ?>"><?= $this->url('demo.vod', ['id' => $vod['id']]) ?></a></div>
    <div class="demo__code"><code>$this-&gt;asset('css/app.css')</code></div>
    <div class="demo__out"><code><?= $this->asset('css/app.css') ?></code></div>
</div>

<h2>JSON a sablonban</h2>
<p class="note"><code>$this-&gt;json($vod)</code>: a <code>&lt;</code>, <code>&gt;</code>, <code>&amp;</code> és az idézőjelek kódolva, így <code>&lt;script&gt;</code>-ben is biztonságos.</p>
<script type="application/json" id="vod-data"><?= $this->json($vod) ?></script>
<pre class="code"><?= $this->json($vod) ?></pre>
