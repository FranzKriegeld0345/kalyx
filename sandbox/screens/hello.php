<?php $this->layout('layouts/app') ?>
<h1>Szia, <?= $name ?>!</h1>
<p>A név az URL-ből jön, és a <code>&lt;?= ?&gt;</code> magától escape-eli. Próbáld ki HTML-lel:
    <a href="<?= $this->url('demo.hello', ['name' => '<b>vastag</b>']) ?>">&lt;b&gt;vastag&lt;/b&gt;</a>.</p>
<p>Nyers HTML csak látható hívással kerül ki: <?= $raw('<strong>ez szándékosan nyers</strong>') ?>.</p>
