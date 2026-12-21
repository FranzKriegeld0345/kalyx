<?php use App\Support\Dates; ?>
<li class="entry">
    <p class="entry__meta">
        <time datetime="<?= $post->published->format('Y-m-d') ?>"><?= Dates::long($post->published) ?></time>
        <?php foreach ($post->tags as $tag): ?> · #<?= $tag ?><?php endforeach ?>
    </p>
    <h2 class="entry__title"><a href="<?= $this->url('journal.post', ['slug' => $post->slug]) ?>"><?= $post->title ?></a></h2>
    <p class="entry__excerpt"><?= $post->excerpt ?></p>
</li>
