<?php $this->layout('layouts/app', ['title' => 'Nincs ilyen oldal']) ?>
<section class="error">
    <p class="eyebrow">404</p>
    <h1>Nincs ilyen oldal.</h1>
    <p><a href="<?= $this->url('home') ?>">Vissza a főoldalra</a></p>
    <?php if ($requestId !== null): ?><small>Kérés: <?= $requestId ?></small><?php endif ?>
</section>
