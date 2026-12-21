<?php $this->layout('layouts/journal') ?>
<?php if ($page->page === 1): ?>
<section class="intro">
    <h1>Egy kicsi PHP framework építésének naplója.</h1>
    <p>Döntések, hibák és ami közben kiderül. A Kalyxról, a VODS-ról, és arról, hogyan lehet varázslat nélkül webet építeni.</p>
</section>
<?php else: ?>
<section class="intro intro--small">
    <p class="label">Bejegyzések</p>
    <h1><?= $page->page ?>. oldal</h1>
</section>
<?php endif ?>

<ol class="entries">
<?php foreach ($page->items as $post): ?>
    <?= $this->component('post-item', ['post' => $post]) ?>
<?php endforeach ?>
</ol>

<?= $this->component('pager', ['page' => $page, 'route' => 'journal.index']) ?>

<?php /* Rendered at most once a minute; the HTML comes from runtime/cache/views between. */ ?>
<?php $this->cached('journal-sidebar', 60, function () use ($tags, $popular): void { ?>
<div class="sidebar">
    <?php if ($popular !== []): ?>
    <section aria-labelledby="popular-title">
        <h2 class="label" id="popular-title">Legolvasottabb</h2>
        <ol class="mini-list">
        <?php foreach ($popular as $post): ?>
            <li><a href="<?= $this->url('journal.post', ['slug' => $post->slug]) ?>"><?= $post->title ?></a> <span><?= $post->views ?></span></li>
        <?php endforeach ?>
        </ol>
    </section>
    <?php endif ?>
    <section aria-labelledby="tags-title">
        <h2 class="label" id="tags-title">Címkék</h2>
        <ul class="tag-cloud">
        <?php foreach ($tags as $tag => $count): ?>
            <li><a href="<?= $this->url('journal.tag', ['tag' => $tag]) ?>">#<?= $tag ?></a> <span><?= $count ?></span></li>
        <?php endforeach ?>
        </ul>
    </section>
</div>
<?php }) ?>
