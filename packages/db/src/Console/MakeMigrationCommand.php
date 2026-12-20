<?php

declare(strict_types=1);

namespace Kalyx\Db\Console;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Files;
use Kalyx\Core\Paths;

#[Command('make:migration', 'Create a migration in schema/changes')]
final readonly class MakeMigrationCommand
{
    public function __construct(private Paths $paths)
    {
    }

    public function __invoke(
        Output $output,
        #[Argument('What it does, in snake_case: create_posts, add_views_to_vods')] string $name,
        #[Option('Create this table')] string $create = '',
        #[Option('Change this table')] string $table = '',
    ): void {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
            throw new CommandFailed(sprintf('"%s" is not a valid migration name: use snake_case, like create_posts.', $name));
        }

        foreach ([$create, $table] as $tableName) {
            if ($tableName !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $tableName) !== 1) {
                throw new CommandFailed(sprintf('"%s" is not a valid table name.', $tableName));
            }
        }

        if ($create === '' && $table === '' && preg_match('/^create_([a-z0-9_]+?)(?:_table)?$/', $name, $match) === 1) {
            $create = $match[1];
        }

        [$stub, $tableName] = match (true) {
            $create !== '' => ['create', $create],
            $table !== '' => ['table', $table],
            default => ['blank', ''],
        };

        $file = $this->paths->changes(gmdate('Y_m_d_His') . '_' . $name . '.php');

        if (glob($this->paths->changes('*_' . $name . '.php')) !== []) {
            throw new CommandFailed(sprintf('A migration called %s already exists.', $name));
        }

        $contents = str_replace('{{ table }}', $tableName, (string) file_get_contents(dirname(__DIR__, 2) . '/resources/stubs/migration-' . $stub . '.stub'));
        Files::write($file, $contents);

        $output->success(sprintf('Created schema/changes/%s. Run it with: kalyx migrate', basename($file)));
    }
}
