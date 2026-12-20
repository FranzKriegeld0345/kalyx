<?php $this->layout('layouts/app') ?>
<h1>Route-ok</h1>
<p class="lead">A routerből olvasva, ahogy később a <code>kalyx routes</code> parancs is mutatja.</p>
<div class="table">
<table>
    <thead><tr><th>Metódus</th><th>Útvonal</th><th>Név</th><th>Handler</th></tr></thead>
    <tbody>
    <?php foreach ($routes as $route): ?>
        <tr>
            <td><code><?= $route['methods'] ?></code></td>
            <td><code><?= $route['path'] ?></code></td>
            <td><?= $route['name'] ?></td>
            <td><code><?= $route['handler'] ?></code></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
</div>
