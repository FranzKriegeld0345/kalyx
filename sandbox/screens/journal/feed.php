<?= $raw('<?xml version="1.0" encoding="utf-8"?>') ?>

<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="hu">
    <title>Kalyx napló</title>
    <subtitle>Egy kicsi PHP framework építésének naplója.</subtitle>
    <link href="<?= $this->url('journal.index') ?>"/>
    <link rel="self" href="<?= $this->url('journal.feed') ?>"/>
    <id><?= $this->url('journal.index') ?></id>
    <updated><?= ($posts[0] ?? null)?->published->format(DATE_ATOM) ?? date(DATE_ATOM) ?></updated>
    <author><name>Bakos Bence</name></author>
<?php foreach ($posts as $post): ?>
    <entry>
        <title><?= $post->title ?></title>
        <link href="<?= $this->url('journal.post', ['slug' => $post->slug]) ?>"/>
        <id><?= $this->url('journal.post', ['slug' => $post->slug]) ?></id>
        <published><?= $post->published->format(DATE_ATOM) ?></published>
        <updated><?= $post->published->format(DATE_ATOM) ?></updated>
        <summary><?= $post->excerpt ?></summary>
        <content type="html"><?= $post->body ?></content>
<?php foreach ($post->tags as $tag): ?>
        <category term="<?= $tag ?>"/>
<?php endforeach ?>
    </entry>
<?php endforeach ?>
</feed>
