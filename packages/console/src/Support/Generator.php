<?php

declare(strict_types=1);

namespace Kalyx\Console\Support;

use Kalyx\Console\CommandFailed;
use Kalyx\Core\Paths;

/**
 * Writes new files from the stubs in resources/stubs. Class names may contain
 * sub-namespaces: "Admin/VodHandler" becomes App\Handlers\Admin\VodHandler.
 */
final readonly class Generator
{
    public function __construct(private Paths $paths)
    {
    }

    /**
     * @param array<string, string> $replacements Placeholder (without braces) => value.
     * @return string The file written, relative to the project root.
     */
    public function file(string $stub, string $target, array $replacements, bool $force = false): string
    {
        if (is_file($target) && !$force) {
            throw new CommandFailed(sprintf('%s already exists. Use --force to overwrite it.', $this->relative($target)));
        }

        $contents = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/stubs/' . $stub . '.stub');

        foreach ($replacements as $key => $value) {
            $contents = str_replace('{{ ' . $key . ' }}', $value, $contents);
        }

        Files::write($target, $contents);

        return $this->relative($target);
    }

    /**
     * Split "Admin/VodHandler" into its sub-namespace and class name, checking every segment.
     *
     * @return array{0: string, 1: string} [sub-namespace with a leading backslash, or '', class name]
     */
    public function className(string $name, string $suffix = ''): array
    {
        $segments = preg_split('~[\\\\/]+~', trim($name, '\\/')) ?: [];

        foreach ($segments as $segment) {
            if (preg_match('/^[A-Z][A-Za-z0-9]*$/', $segment) !== 1) {
                throw new CommandFailed(sprintf('"%s" is not a valid class name: use StudlyCase, like VodHandler.', $name));
            }
        }

        $class = (string) array_pop($segments);

        if ($suffix !== '' && !str_ends_with($class, $suffix)) {
            $class .= $suffix;
        }

        return [$segments === [] ? '' : '\\' . implode('\\', $segments), $class];
    }

    /** The file path below a folder for a sub-namespace and class: "Admin/VodHandler.php". */
    public static function classFile(string $sub, string $class): string
    {
        return ltrim(str_replace('\\', '/', $sub) . '/' . $class . '.php', '/');
    }

    /** "VodHandler" without "Handler" in kebab-case: "vod". */
    public static function kebab(string $class, string $suffix = ''): string
    {
        $base = $suffix !== '' && str_ends_with($class, $suffix) ? substr($class, 0, -strlen($suffix)) : $class;

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $base));
    }

    /** The application's root namespace: the PSR-4 prefix mapped to src/ in composer.json. */
    public function rootNamespace(): string
    {
        $composer = $this->paths->root('composer.json');
        $data = is_file($composer) ? json_decode((string) file_get_contents($composer), true) : null;
        $autoload = is_array($data) && is_array($data['autoload'] ?? null) ? $data['autoload'] : [];
        $map = is_array($autoload['psr-4'] ?? null) ? $autoload['psr-4'] : [];

        foreach ($map as $prefix => $directory) {
            if (is_string($directory) && trim($directory, '/') === 'src') {
                return rtrim((string) $prefix, '\\');
            }
        }

        return 'App';
    }

    public function relative(string $file): string
    {
        $root = rtrim($this->paths->root(), '/\\') . '/';
        $file = str_replace('\\', '/', $file);
        $root = str_replace('\\', '/', $root);

        return str_starts_with($file, $root) ? substr($file, strlen($root)) : $file;
    }
}
