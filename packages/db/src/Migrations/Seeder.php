<?php

declare(strict_types=1);

namespace Kalyx\Db\Migrations;

use Kalyx\Core\Container\Container;

/**
 * Runs the files in schema/seeds in name order. Each returns a closure; its parameters
 * are filled from the container, so a seed asks for what it needs:
 *
 *     // schema/seeds/01_categories.php
 *     return static function (Database $db): void {
 *         $db->table('categories')->upsert([['slug' => 'games', 'name' => 'Games']], ['slug']);
 *     };
 *
 * Seeds run again on every `kalyx db:seed`, so write them to be repeatable (upsert).
 */
final readonly class Seeder
{
    public function __construct(
        private Container $container,
        private string $directory,
    ) {
    }

    /**
     * @return list<string> The seeds run.
     */
    public function run(?string $only = null): array
    {
        $files = $this->files();

        if ($only !== null) {
            if (!isset($files[$only])) {
                throw new \UnexpectedValueException(sprintf('There is no seed "%s" in %s.', $only, $this->directory));
            }

            $files = [$only => $files[$only]];
        }

        foreach ($files as $file) {
            $seed = (static fn (string $file): mixed => require $file)($file);

            if (!$seed instanceof \Closure) {
                throw new \UnexpectedValueException(sprintf('%s must return a closure.', basename($file)));
            }

            $this->container->call($seed, '__invoke');
        }

        return array_keys($files);
    }

    /**
     * @return array<string, string>
     */
    public function files(): array
    {
        $files = [];

        foreach (glob($this->directory . '/*.php') ?: [] as $file) {
            $files[basename($file, '.php')] = $file;
        }

        ksort($files, SORT_STRING);

        return $files;
    }
}
