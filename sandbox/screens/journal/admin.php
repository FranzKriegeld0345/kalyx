<?php $this->layout('layouts/journal') ?>
<section class="intro intro--small">
    <p class="label">Szerkesztő</p>
    <h1>Hozzászólások</h1>
    <form class="signed-in" action="<?= $this->url('journal.sign-out') ?>" method="post">
        <?= $raw($csrf->field()) ?>
        <span>Belépve: <?= $auth->user()?->login ?></span>
        <button class="button button--quiet" type="submit">Kilépés</button>
    </form>
</section>
<?php if ($message !== null): ?><p class="notice" role="status"><?= $message ?></p><?php endif ?>

<?php foreach ([['Jóváhagyásra vár', $waiting, true], ['Megjelent', $approved, false]] as [$heading, $comments, $canApprove]): ?>
<section class="moderation">
    <h2><?= $heading ?> <span><?= count($comments) ?></span></h2>
    <?php if ($comments === []): ?><p class="moderation__empty">Nincs ilyen hozzászólás.</p><?php endif ?>
    <?php foreach ($comments as $comment): ?>
    <div class="moderation__item">
        <?= $this->component('comment', ['comment' => $comment]) ?>
        <p class="moderation__post"><a href="<?= $this->url('journal.post', ['slug' => $comment->postSlug]) ?>"><?= $comment->postTitle ?></a></p>
        <div class="moderation__actions">
            <?php if ($canApprove): ?>
            <form action="<?= $this->url('journal.admin.approve', ['id' => $comment->id]) ?>" method="post">
                <?= $raw($csrf->field()) ?>
                <button class="button" type="submit">Jóváhagyás</button>
            </form>
            <?php endif ?>
            <form action="<?= $this->url('journal.admin.delete', ['id' => $comment->id]) ?>" method="post">
                <?= $raw($csrf->field()) ?>
                <button class="button button--quiet" type="submit">Törlés</button>
            </form>
        </div>
    </div>
    <?php endforeach ?>
</section>
<?php endforeach ?>
