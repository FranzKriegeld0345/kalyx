<?php $this->layout('layouts/journal', ['query' => $query]) ?>
<section class="intro intro--small">
    <p class="label">Keresés</p>
    <h1><?= $query === '' ? 'Mit keresel?' : '„' . $query . '”' ?></h1>
    <form class="search search--large" action="<?= $this->url('journal.search') ?>" method="get" role="search">
        <label class="visually-hidden" for="q-page">Keresés a naplóban</label>
        <input id="q-page" type="search" name="q" value="<?= $query ?>" maxlength="100" placeholder="pl. escape, migráció" autofocus>
        <button type="submit">Keresés</button>
    </form>
</section>

<?php if ($page !== null): ?>
    <p class="result-count"><?= $page->total === 0 ? 'Nincs találat.' : $page->total . ' találat' ?></p>
    <ol class="entries">
    <?php foreach ($page->items as $post): ?>
        <?= $this->component('post-item', ['post' => $post]) ?>
    <?php endforeach ?>
    </ol>
    <?= $this->component('pager', ['page' => $page, 'route' => 'journal.search', 'params' => ['q' => $query]]) ?>
<?php elseif ($query !== ''): ?>
    <p class="result-count">Legalább két betűt írj be.</p>
<?php endif ?>
