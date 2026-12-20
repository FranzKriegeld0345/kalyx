<?php $this->layout('layouts/journal') ?>
<section class="intro intro--small">
    <p class="label">Címke</p>
    <h1>#<?= $tag ?></h1>
    <p><?= count($posts) ?> bejegyzés · <a href="<?= $this->url('journal.index') ?>">mind</a></p>
</section>

<ol class="entries">
<?php foreach ($posts as $post): ?>
    <?= $this->component('post-item', ['post' => $post]) ?>
<?php endforeach ?>
</ol>
