<!DOCTYPE html>
<html>
<head>
<title><?= $title ?? 'Kalyx' ?></title>
<link rel="stylesheet" href="<?= $this->asset('css/app.css') ?>">
<?= $this->section('head') ?>
</head>
<body><?= $this->section('content') ?></body>
</html>
