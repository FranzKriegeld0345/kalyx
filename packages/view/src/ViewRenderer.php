<?php

declare(strict_types=1);

namespace Kalyx\View;

use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Core\Paths;

/**
 * Renders views from screens/. Templates are compiled once into the cache folder and
 * compiled again when the source file is newer.
 */
final class ViewRenderer
{
    private const string NAME = '~^[A-Za-z0-9_-]+(?:/[A-Za-z0-9_.-]+)*$~';

    private ?Urls $urls = null;

    /** @var array<string, string> */
    private array $versions = [];

    /** @var array<string, mixed> */
    private array $shared = [];

    private readonly Compiler $compiler;

    /**
     * @param \Closure(): Urls $urlsFactory Resolved on first use, so rendering without links never loads the routes.
     */
    public function __construct(
        private readonly Paths $paths,
        private readonly \Closure $urlsFactory,
        private readonly string $cacheDirectory,
    ) {
        $this->compiler = new Compiler();
    }

    /**
     * Give a variable to every template, component and layout. For service providers;
     * data passed to a view wins over a shared value with the same name.
     */
    public function share(string $name, mixed $value): void
    {
        $this->shared[$name] = $value;
    }

    public function render(View $view): string
    {
        $data = [...$this->shared, ...$view->data];
        $template = new Template($this);
        $content = $template->run($this->compiled($view->name), $data);
        $seen = [$view->name => true];

        while (($layout = $template->pendingLayout()) !== null) {
            [$name, $extra] = $layout;

            if (isset($seen[$name])) {
                throw new TemplateError(sprintf('Layout loop: "%s" is used twice.', $name));
            }

            $seen[$name] = true;
            $sections = $template->sectionsFor($content);
            $data = [...$data, ...$extra];

            $template = new Template($this, $sections);
            $content = $template->run($this->compiled($name), $data);
        }

        return $content;
    }

    public function exists(string $name): bool
    {
        return preg_match(self::NAME, $name) === 1 && is_file($this->source($name));
    }

    /** @internal */
    public function urls(): Urls
    {
        return $this->urls ??= ($this->urlsFactory)();
    }

    /** @internal */
    public function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $url = $this->urls()->to($path);

        if (!isset($this->versions[$path])) {
            $file = $this->paths->public($path);
            $this->versions[$path] = is_file($file) ? substr((string) md5_file($file), 0, 10) : '';
        }

        return $this->versions[$path] === '' ? $url : $url . '?v=' . $this->versions[$path];
    }

    /**
     * @internal
     * @param \Closure(): void $render
     */
    public function fragment(string $key, int $seconds, \Closure $render): string
    {
        $file = $this->cacheDirectory . '/fragments/' . hash('sha256', $key) . '.html';

        if (is_file($file) && filemtime($file) + $seconds > time()) {
            return (string) file_get_contents($file);
        }

        $level = ob_get_level();
        ob_start();

        try {
            $render();
        } catch (\Throwable $error) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $error;
        }

        $html = (string) ob_get_clean();
        $this->write($file, $html);

        return $html;
    }

    private function source(string $name): string
    {
        return $this->paths->screens($name . '.php');
    }

    private function compiled(string $name): string
    {
        if (preg_match(self::NAME, $name) !== 1 || str_contains('/' . $name . '/', '/../')) {
            throw new TemplateError(sprintf('"%s" is not a valid template name.', $name));
        }

        $source = $this->source($name);

        if (!is_file($source)) {
            throw new TemplateError(sprintf('Template "%s" not found: %s does not exist.', $name, $source));
        }

        $compiled = $this->cacheDirectory . '/' . hash('sha256', $source) . '.php';

        if (!is_file($compiled) || filemtime($compiled) < filemtime($source)) {
            $this->write($compiled, $this->compiler->compile((string) file_get_contents($source), $source));
        }

        return $compiled;
    }

    private function write(string $file, string $contents): void
    {
        $directory = dirname($file);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new TemplateError(sprintf('Cannot create the cache folder %s.', $directory));
        }

        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (file_put_contents($temporary, $contents) === false || !rename($temporary, $file)) {
            @unlink($temporary);

            throw new TemplateError(sprintf('Cannot write %s.', $file));
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }
    }
}
