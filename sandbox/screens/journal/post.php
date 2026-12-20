<?php
use App\Support\Dates;

$this->layout('layouts/journal');
?>
<?php $this->start('head') ?>
    <meta property="og:type" content="article">
    <meta property="article:published_time" content="<?= $post->published->format(DATE_ATOM) ?>">
<?php $this->end() ?>

<article class="post">
    <header class="post__header">
        <p class="post__meta">
            <time datetime="<?= $post->published->format('Y-m-d') ?>"><?= Dates::long($post->published) ?></time>
            · <?= $post->readingMinutes() ?> perc
        </p>
        <h1><?= $post->title ?></h1>
        <p class="post__lead"><?= $post->excerpt ?></p>
    </header>

    <div class="prose">
<?= $raw($post->body) ?>
    </div>

    <footer class="post__footer">
        <ul class="post__tags">
        <?php foreach ($post->tags as $tag): ?>
            <li><a href="<?= $this->url('journal.tag', ['tag' => $tag]) ?>">#<?= $tag ?></a></li>
        <?php endforeach ?>
        </ul>
    </footer>
</article>

<nav class="pager" aria-label="Bejegyzések között">
    <?php if ($older !== null): ?>
        <a class="pager__link" href="<?= $this->url('journal.post', ['slug' => $older->slug]) ?>"><span class="label">Régebbi</span><?= $older->title ?></a>
    <?php else: ?><span></span><?php endif ?>
    <?php if ($newer !== null): ?>
        <a class="pager__link pager__link--next" href="<?= $this->url('journal.post', ['slug' => $newer->slug]) ?>"><span class="label">Újabb</span><?= $newer->title ?></a>
    <?php endif ?>
</nav>
