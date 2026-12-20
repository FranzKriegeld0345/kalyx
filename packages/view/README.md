# kalyx-view

Views for [Kalyx](https://github.com/FranzKriegeld0345/kalyx): plain PHP templates where
`<?= $value ?>` is escaped by default, with layouts, sections, components, versioned assets
and cached fragments.

> This is a read-only mirror. Issues and pull requests go to the main repository.

```bash
composer require bencebakos/kalyx-view
```

Requires PHP 8.4 or newer and `bencebakos/kalyx-core`.

## Setup

```php
// public/index.php
use Kalyx\Core\Application;
use Kalyx\View\ViewProvider;

Application::create(dirname(__DIR__), [ViewProvider::class])->run();
```

A handler returns a `View`. There is no global `view()` helper:

```php
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\View\View;

#[Get('/vod/{id:\d+}', name: 'vod.show')]
public function show(int $id): View
{
    return new View('vod/show', ['vod' => $this->vods->findOrFail($id)]);
}
```

## Templates

Templates live in `screens/` and are plain PHP. Inside, `$this` is a `Kalyx\View\Template`.

```php
<?php // screens/vod/show.php ?>
<?php $this->layout('layouts/app', ['title' => $vod->title]) ?>

<?php $this->start('head') ?>
<meta property="og:title" content="<?= $vod->title ?>">
<?php $this->end() ?>

<h1><?= $vod->title ?></h1>                         <!-- escaped -->
<?= $raw($vod->descriptionHtml) ?>                 <!-- printed as it is: a visible opt-in -->
<?= $this->component('vod-card', ['vod' => $vod]) ?>
<a href="<?= $this->url('vod.show', ['id' => $vod->id]) ?>">Link</a>
<script>const vod = <?= $this->json($vod->toArray()) ?>;</script>
```

```php
<?php // screens/layouts/app.php ?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <title><?= $title ?? 'VODS' ?></title>
    <link rel="stylesheet" href="<?= $this->asset('css/app.css') ?>">
    <?= $this->section('head') ?>
</head>
<body><?= $this->section('content') ?></body>
</html>
```

| In a template | Does |
| --- | --- |
| `<?= $x ?>` | Prints `$x` escaped for HTML. Arrays and objects without `__toString` are an error. |
| `<?= $raw($html) ?>` | Prints HTML as it is. Only for HTML you built or trust. |
| `$this->layout($name, $data)` | Renders this template inside a layout. Layouts can have layouts. |
| `$this->start($name)` … `$this->end()` | Captures a section; `$this->section($name)` prints it in the layout. |
| `$this->component($name, $props)` | `screens/components/<name>.php`, which sees only `$props`. |
| `$this->include($name, $data)` | Another template with its own data. |
| `$this->url($route, $params)` | URL of a named route. |
| `$this->asset($path)` | URL of a file in `public/` with `?v=<hash>`. |
| `$this->json($data)` | JSON that is safe in `<script>` and in quoted attributes. |
| `$this->cached($key, $seconds, fn)` | Caches a part of the page in `runtime/cache/views/fragments`. |

### How the escaping works

Before a template runs, its `<?= expr ?>` tags are rewritten to `<?= $this->escape(expr) ?>`
and the result is cached in `runtime/cache/views/`. That is the only change: the file stays
plain PHP, line numbers stay the same, and it is compiled again when the source is newer.
`<?php echo … ?>` is not rewritten and prints raw, so always print with `<?= ?>`.

## Error pages

With the provider registered, error responses use `screens/errors/<status>.php`, or
`screens/errors/default.php`, with your layout. The data is `$status`, `$title`, `$requestId`
and, only in debug mode, `$error`. JSON requests and missing templates fall back to the core page.

## License

MIT
