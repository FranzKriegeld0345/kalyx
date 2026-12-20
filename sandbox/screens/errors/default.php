<?php $this->layout('layouts/app', ['title' => 'Hiba ' . $status]) ?>
<section class="error">
    <p class="eyebrow"><?= $status ?></p>
    <h1><?= $title ?? ($status >= 500 ? 'Valami elromlott.' : 'Ez nem sikerült.') ?></h1>
    <?php if ($error !== null): ?>
        <pre><?= $error::class ?>: <?= $error->getMessage() ?>

<?= $error->getFile() ?>:<?= $error->getLine() ?></pre>
    <?php endif ?>
    <p><a href="<?= $this->url('home') ?>">Vissza a főoldalra</a></p>
    <?php if ($requestId !== null): ?><small>Kérés: <?= $requestId ?></small><?php endif ?>
</section>
