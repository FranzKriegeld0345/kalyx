<?php $this->layout('layouts/journal') ?>
<section class="intro intro--small">
    <p class="label">Szerkesztő</p>
    <h1>Belépés</h1>
</section>

<form class="form" action="<?= $this->url('journal.sign-in.check') ?>" method="post">
    <?= $raw($csrf->field()) ?>
    <?php if ($error !== null): ?><p class="notice notice--error" role="alert"><?= $error ?></p><?php endif ?>
    <div class="field">
        <label for="login">Név</label>
        <input id="login" name="login" value="<?= $login ?>" autocomplete="username" autocapitalize="none" required>
    </div>
    <div class="field">
        <label for="password">Jelszó</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
    </div>
    <button class="button" type="submit">Belépés</button>
</form>
