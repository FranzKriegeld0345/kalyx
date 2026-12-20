<?php
$pageTitle = isset($title) ? $title . ' · Kalyx napló' : 'Kalyx napló';
$pageDescription = $description ?? 'Egy kicsi PHP framework építésének naplója.';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="<?= $pageDescription ?>">
    <meta property="og:title" content="<?= $title ?? 'Kalyx napló' ?>">
    <meta property="og:description" content="<?= $pageDescription ?>">
    <meta property="og:site_name" content="Kalyx napló">
    <link rel="alternate" type="application/atom+xml" title="Kalyx napló" href="<?= $this->url('journal.feed') ?>">
    <link rel="stylesheet" href="<?= $this->asset('css/journal.css') ?>">
    <?= $this->section('head') ?>
</head>
<body>
<div class="page">
    <header class="masthead">
        <a class="masthead__name" href="<?= $this->url('journal.index') ?>">Kalyx napló</a>
        <nav class="masthead__nav" aria-label="Fő menü">
            <a href="<?= $this->url('journal.index') ?>">Bejegyzések</a>
            <a href="<?= $this->url('journal.about') ?>">Rólam</a>
            <a href="<?= $this->url('journal.feed') ?>">Feed</a>
        </nav>
    </header>

    <main>
<?= $this->section('content') ?>
    </main>

    <footer class="colophon">
        <p>A Kalyx frameworkön fut, adatbázis nélkül. <a href="<?= $this->url('home') ?>">Tesztoldal</a> · <a href="https://github.com/FranzKriegeld0345/kalyx">Forráskód</a></p>
    </footer>
</div>
</body>
</html>
