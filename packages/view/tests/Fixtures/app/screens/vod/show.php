<?php $this->layout('layouts/app') ?>
<?php $this->start('head') ?><meta name="vod" content="<?= $vod['id'] ?>"><?php $this->end() ?>
<h1><?= $vod['title'] ?></h1>
<?= $this->component('vod-card', ['vod' => $vod]) ?>
<script>window.vod = <?= $this->json($vod) ?>;</script>
<?= $raw('<em>trusted</em>') ?>
