<?php if (str_starts_with($path, '/naplo')): ?>
<?php $this->layout('layouts/journal', ['title' => 'Nincs ilyen oldal']) ?>
<section class="intro intro--small">
    <p class="label">404</p>
    <h1>Ezt a bejegyzést nem találom.</h1>
    <p>Lehet, hogy elírás, vagy még nem jelent meg. Keress rá, vagy nézd meg az <a href="<?= $this->url('journal.archive') ?>">archívumot</a>.</p>
    <form class="search search--large" action="<?= $this->url('journal.search') ?>" method="get" role="search">
        <label class="visually-hidden" for="q-404">Keresés a naplóban</label>
        <input id="q-404" type="search" name="q" maxlength="100" placeholder="pl. escape, migráció">
        <button type="submit">Keresés</button>
    </form>
    <?php if ($requestId !== null): ?><p class="request-id">Kérés: <?= $requestId ?></p><?php endif ?>
</section>
<?php else: ?>
<?php $this->layout('layouts/app', ['title' => 'Nincs ilyen oldal']) ?>
<section class="error">
    <p class="eyebrow">404</p>
    <h1>Nincs ilyen oldal.</h1>
    <p><a href="<?= $this->url('home') ?>">Vissza a főoldalra</a></p>
    <?php if ($requestId !== null): ?><small>Kérés: <?= $requestId ?></small><?php endif ?>
</section>
<?php endif ?>
