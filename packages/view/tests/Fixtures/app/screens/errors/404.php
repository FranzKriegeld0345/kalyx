<?php $this->layout('layouts/base', ['title' => 'Nincs ilyen oldal']) ?>
<h1><?= $status ?> – nincs ilyen oldal</h1>
<p class="path"><?= $path ?></p>
<?php if ($requestId !== null): ?><small><?= $requestId ?></small><?php endif ?>
