<?php $this->layout('layouts/journal') ?>
<section class="intro">
    <h1>Egy kicsi PHP framework építésének naplója.</h1>
    <p>Döntések, hibák és ami közben kiderül. A Kalyxról, a VODS-ról, és arról, hogyan lehet varázslat nélkül webet építeni.</p>
</section>

<ol class="entries" reversed>
<?php foreach ($posts as $post): ?>
    <?= $this->component('post-item', ['post' => $post]) ?>
<?php endforeach ?>
</ol>

<aside class="tags" aria-label="Címkék">
    <h2 class="label">Címkék</h2>
    <ul>
    <?php foreach ($tags as $tag => $count): ?>
        <li><a href="<?= $this->url('journal.tag', ['tag' => $tag]) ?>">#<?= $tag ?></a> <span><?= $count ?></span></li>
    <?php endforeach ?>
    </ul>
</aside>
