<?php $this->layout('layouts/journal') ?>
<section class="intro intro--small">
    <p class="label">Hozzászólás</p>
    <h1><?= $post->title ?></h1>
    <p><a href="<?= $this->url('journal.post', ['slug' => $post->slug]) ?>">Vissza a bejegyzéshez</a></p>
</section>

<form class="form" action="<?= $this->url('journal.comment.save', ['slug' => $post->slug]) ?>" method="post">
    <?= $raw($csrf->field()) ?>
    <input type="hidden" name="opened" value="<?= $opened ?>">
    <?php if (isset($errors['form'])): ?><p class="notice notice--error" role="alert"><?= $errors['form'] ?></p><?php endif ?>

    <div class="field">
        <label for="name">Név</label>
        <input id="name" name="name" value="<?= $name ?>" maxlength="60" autocomplete="name" required<?php if (isset($errors['name'])): ?> aria-invalid="true" aria-describedby="name-error"<?php endif ?>>
        <?php if (isset($errors['name'])): ?><p class="field__error" id="name-error"><?= $errors['name'] ?></p><?php endif ?>
    </div>
    <div class="field">
        <label for="body">Hozzászólás</label>
        <textarea id="body" name="body" rows="7" maxlength="2000" required<?php if (isset($errors['body'])): ?> aria-invalid="true" aria-describedby="body-error"<?php endif ?>><?= $body ?></textarea>
        <?php if (isset($errors['body'])): ?><p class="field__error" id="body-error"><?= $errors['body'] ?></p><?php endif ?>
    </div>
    <div class="visually-hidden" aria-hidden="true">
        <label for="website">Ezt hagyd üresen</label>
        <input id="website" name="website" tabindex="-1" autocomplete="off">
    </div>
    <p class="field__hint">A név és a szöveg nyilvános lesz. E-mail-címet nem kérek. Jóváhagyás után jelenik meg.</p>
    <button class="button" type="submit">Küldés</button>
</form>
