<?php $this->cached('categories', 60, function () use ($value): void { ?>
<b><?= $value ?></b>
<?php }) ?>
