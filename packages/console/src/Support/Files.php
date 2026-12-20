<?php

declare(strict_types=1);

namespace Kalyx\Console\Support;

use Kalyx\Console\CommandFailed;

/**
 * File helpers for commands: atomic writes and emptying a folder.
 */
final class Files
{
    public static function write(string $file, string $contents): void
    {
        $directory = dirname($file);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new CommandFailed(sprintf('Cannot create the folder %s.', $directory));
        }

        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (file_put_contents($temporary, $contents) === false || !rename($temporary, $file)) {
            @unlink($temporary);

            throw new CommandFailed(sprintf('Cannot write %s.', $file));
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }
    }

    /**
     * Delete everything inside $directory (not the folder itself), keeping .gitignore files.
     *
     * @return int The number of files deleted.
     */
    public static function emptyDirectory(string $directory): int
    {
        if (!is_dir($directory)) {
            return 0;
        }

        $deleted = 0;
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            if (!$item instanceof \SplFileInfo || $item->getFilename() === '.gitignore') {
                continue;
            }

            if ($item->isDir() && !$item->isLink()) {
                @rmdir($item->getPathname());
                continue;
            }

            if (unlink($item->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
