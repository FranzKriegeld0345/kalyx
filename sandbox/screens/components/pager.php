<?php
/**
 * Page links for a Kalyx\Db\Query\Page.
 * Props: $page, $route (route name), $params (other query values, like ['q' => …]).
 */
$params ??= [];
$link = fn (int $number): string => $this->url($route, $number > 1 ? [...$params, 'oldal' => $number] : $params);
?>
<?php if ($page->lastPage() > 1): ?>
<nav class="paging" aria-label="Oldalak">
    <?php if ($page->hasPrevious()): ?>
        <a class="paging__step" href="<?= $link($page->page - 1) ?>" rel="prev">← Újabbak</a>
    <?php else: ?><span class="paging__step" aria-hidden="true"></span><?php endif ?>
    <span class="paging__where"><?= $page->page ?> / <?= $page->lastPage() ?></span>
    <?php if ($page->hasNext()): ?>
        <a class="paging__step paging__step--next" href="<?= $link($page->page + 1) ?>" rel="next">Régebbiek →</a>
    <?php else: ?><span class="paging__step" aria-hidden="true"></span><?php endif ?>
</nav>
<?php endif ?>
