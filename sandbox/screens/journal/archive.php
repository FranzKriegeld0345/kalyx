<?php
use App\Support\Dates;

$this->layout('layouts/journal');
?>
<section class="intro intro--small">
    <p class="label">Archívum</p>
    <h1>Minden bejegyzés</h1>
</section>

<?php foreach ($months as $month => $posts): ?>
<section class="archive-month">
    <h2><?= Dates::month($month) ?> <span><?= count($posts) ?></span></h2>
    <ul class="archive-list">
    <?php foreach ($posts as $post): ?>
        <li>
            <time datetime="<?= $post->published->format('Y-m-d') ?>"><?= $post->published->format('m. d.') ?></time>
            <a href="<?= $this->url('journal.post', ['slug' => $post->slug]) ?>"><?= $post->title ?></a>
        </li>
    <?php endforeach ?>
    </ul>
</section>
<?php endforeach ?>
