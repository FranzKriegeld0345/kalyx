<?php use App\Support\Dates; ?>
<li class="entry">
    <time class="entry__date" datetime="<?= $post->published->format('Y-m-d') ?>"><?= Dates::long($post->published) ?></time>
    <h2 class="entry__title"><a href="<?= $this->url('journal.post', ['slug' => $post->slug]) ?>"><?= $post->title ?></a></h2>
    <p class="entry__excerpt"><?= $post->excerpt ?></p>
</li>
