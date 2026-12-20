<article class="card">
    <header>
        <code><?= $name ?></code>
        <span class="status status--<?= $status === 'kész' ? 'ok' : 'plan' ?>"><?= $status ?></span>
    </header>
    <p><?= $what ?></p>
</article>
