# kalyx-console

The `kalyx` command line for [Kalyx](https://github.com/FranzKriegeld0345/kalyx) applications:
commands written as small attributed classes, generators, caches and introspection.

```bash
composer require bencebakos/kalyx-console
```

Requires PHP 8.4 or newer. Runs on `symfony/console`, but commands never see it.

## Setup

Create `bin/kalyx` in the application:

```php
#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\AppProvider;
use Kalyx\Console\Console;
use Kalyx\Console\ConsoleProvider;
use Kalyx\Core\Application;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Application::create(dirname(__DIR__), [ConsoleProvider::class, AppProvider::class]);

exit(Console::for($app)->run());
```

Then `php bin/kalyx list` shows every command.

## Built-in commands

| Command | What it does |
| --- | --- |
| `about` | Framework and PHP version, installed Kalyx packages, whether caches are on |
| `routes` | The route table: method, path, name, handler, middleware (`--filter=vod`) |
| `config` | Setting keys and their types. Values are never printed: settings hold secrets |
| `paths` | Where every folder of the application is |
| `graph` | Routes, handlers, middleware, commands and services, and how they connect |
| `route:cache`, `route:clear` | Write or remove `runtime/cache/routes.php` |
| `config:cache`, `config:clear` | Write or remove `runtime/cache/config.php` (settings and `.env` merged) |
| `cache:clear` | Empty `runtime/cache`: routes, config, compiled templates, fragments |
| `make:handler`, `make:layer`, `make:command`, `make:component` | Create a file from a template. Never overwrite without `--force` |
| `serve` | PHP's built-in server for development (`--port=8080`) |

`about`, `routes`, `config`, `paths` and `graph` take `--json`. Every JSON output carries
`"schema": 1`; the number goes up only when a field changes meaning or is removed, so
editors and scripts can rely on it. Routes, commands and graph edges include the file
and line where they were defined.

With the caches on, a changed route or setting has no effect until the cache is
written again: run `route:cache` and `config:cache` as part of every deploy.

## Writing a command

```php
namespace App\Commands;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;

#[Command('vods:import', 'Import VODs from a channel')]
final readonly class ImportVods
{
    public function __construct(private VodImporter $importer)
    {
    }

    public function __invoke(
        Output $output,
        #[Argument('Channel name')] string $channel,
        #[Option('At most this many', 'l')] int $limit = 50,
        #[Option('Only show what would change')] bool $dryRun = false,
    ): int {
        if ($limit < 1) {
            throw new CommandFailed('--limit must be at least 1.');
        }

        $count = $this->importer->import($channel, $limit, $dryRun);
        $output->success(sprintf('%d VOD(s) imported.', $count));

        return 0;
    }
}
```

The parameters of `__invoke()` are the command's input:

- without a default: a required argument (`kalyx vods:import shroud`),
- with a default: an option (`--limit=10`, `-l 10`); camelCase names become kebab-case (`--dry-run`),
- `bool` (must default to `false`): a flag,
- `array`: an option that can be repeated (`--tag=a --tag=b`),
- `Output` and any class: injected, like the constructor's services.

Values are converted to the parameter's type; `--limit=many` stops with an error before
the command runs. `#[Argument]` makes a parameter with a default an optional argument.
Return an `int` for the exit code (nothing means `0`); throw `CommandFailed` to stop with a
message and exit code 1.

`Output` prints text as given: `<b>` stays `<b>`, it is never read as formatting.
It has `line`, `info`, `title`, `success`, `warning`, `error`, `table` and `json`.

Register application commands in `paths/console.php`:

```php
use App\Commands\ImportVods;
use Kalyx\Console\Commands;

return static function (Commands $commands): void {
    $commands->add(ImportVods::class);
};
```

Packages register theirs in their service provider by extending the `Commands` binding.
Two commands with the same name stop the CLI with an error naming both classes.

## License

MIT
