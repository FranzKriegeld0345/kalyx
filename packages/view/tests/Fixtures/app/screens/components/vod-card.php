<article class="vod-card">
    <a href="<?= $this->url('vod.show', ['id' => $vod['id'], 't' => 30]) ?>"><?= $vod['title'] ?></a>
    <span><?= $vod['category'] ?></span>
    <span><?= isset($title) ? 'leak' : 'isolated' ?></span>
</article>
