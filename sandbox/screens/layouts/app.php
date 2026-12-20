<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= $title ?? 'Kalyx' ?></title>
    <link rel="stylesheet" href="<?= $this->asset('css/app.css') ?>">
    <?= $this->section('head') ?>
</head>
<body>
<header class="top">
    <a class="brand" href="<?= $this->url('home') ?>">kalyx<span>/sandbox</span></a>
    <nav>
        <a href="<?= $this->url('journal.index') ?>">Napló</a>
        <a href="<?= $this->url('demo.views') ?>">Sablonok</a>
        <a href="<?= $this->url('routes') ?>">Route-ok</a>
        <a href="https://github.com/FranzKriegeld0345/kalyx">GitHub</a>
    </nav>
</header>
<main class="wrap">
<?= $this->section('content') ?>
</main>
<?php if ($this->hasSection('aside')): ?>
<aside class="wrap aside"><?= $this->section('aside') ?></aside>
<?php endif ?>
<footer class="wrap foot">Kalyx tesztoldal · PHP <?= PHP_VERSION ?></footer>
</body>
</html>
