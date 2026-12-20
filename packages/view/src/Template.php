<?php

declare(strict_types=1);

namespace Kalyx\View;

/**
 * `$this` inside a template. Everything a template can do is a method here, so it can be
 * followed with one click: there are no global helpers.
 *
 * Output with `<?= $value ?>` is escaped. HTML is only printed as it is when it is a Raw
 * value: `$raw($html)`, a section, a component or json().
 */
final class Template
{
    private ?string $layout = null;

    /** @var array<string, mixed> */
    private array $layoutData = [];

    /** @var list<string> */
    private array $open = [];

    /** @var array<string, string> Sections this template defined itself. */
    private array $own = [];

    /**
     * @param array<string, string> $sections
     */
    public function __construct(
        private readonly ViewRenderer $renderer,
        private array $sections = [],
    ) {
    }

    /** Called by every `<?= ?>`. */
    public function escape(mixed $value): string
    {
        return match (true) {
            $value instanceof Raw => $value->html,
            $value === null, $value === false => '',
            $value instanceof \BackedEnum => self::html((string) $value->value),
            is_scalar($value), $value instanceof \Stringable => self::html((string) $value),
            default => throw new TemplateError(sprintf('Cannot print %s in a template.', get_debug_type($value))),
        };
    }

    /** Print HTML as it is. Use only for HTML you built or trust. */
    public function raw(string|\Stringable $html): Raw
    {
        return new Raw((string) $html);
    }

    /**
     * Render this template inside a layout. The layout gets the same data plus `$data`,
     * this template's sections, and its remaining output as the "content" section.
     *
     * @param array<string, mixed> $data
     */
    public function layout(string $name, array $data = []): void
    {
        $this->layout = $name;
        $this->layoutData = $data;
    }

    public function start(string $section): void
    {
        $this->open[] = $section;
        ob_start();
    }

    public function end(): void
    {
        $section = array_pop($this->open) ?? throw new TemplateError('end() without a matching start().');
        $this->sections[$section] = $this->own[$section] = (string) ob_get_clean();
    }

    public function section(string $name, string $default = ''): Raw
    {
        return new Raw($this->sections[$name] ?? $default);
    }

    public function hasSection(string $name): bool
    {
        return isset($this->sections[$name]);
    }

    /**
     * A component from screens/components/<name>.php. It sees only its own props.
     *
     * @param array<string, mixed> $props
     */
    public function component(string $name, array $props = []): Raw
    {
        return new Raw($this->renderer->render(new View('components/' . $name, $props)));
    }

    /**
     * Another template, with its own data.
     *
     * @param array<string, mixed> $data
     */
    public function include(string $name, array $data = []): Raw
    {
        return new Raw($this->renderer->render(new View($name, $data)));
    }

    /**
     * URL of a named route.
     *
     * @param array<string, scalar> $parameters
     */
    public function url(string $name, array $parameters = []): string
    {
        return $this->renderer->urls()->route($name, $parameters);
    }

    /** URL of a file in public/, with a version hash so a new deploy is never served from an old cache. */
    public function asset(string $path): string
    {
        return $this->renderer->asset($path);
    }

    /** JSON that is safe inside <script> and inside a quoted attribute. */
    public function json(mixed $data): Raw
    {
        return new Raw(json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE,
        ));
    }

    /**
     * Cache a rarely changing part of the page in a file, under a key. Used as a statement,
     * because the part itself is template code:
     *
     *     <?php $this->cached('categories', 600, function () use ($categories): void { ?>
     *         …
     *     <?php }) ?>
     *
     * @param \Closure(): void $render Prints the part, like the rest of the template.
     */
    public function cached(string $key, int $seconds, \Closure $render): void
    {
        echo $this->renderer->fragment($key, $seconds, $render);
    }

    /**
     * Run one compiled template file with its data and return the output.
     *
     * @internal Used by ViewRenderer.
     * @param array<string, mixed> $data
     */
    public function run(string $file, array $data): string
    {
        if (array_key_exists('this', $data) || array_key_exists('raw', $data)) {
            throw new TemplateError('"this" and "raw" are reserved names in template data.');
        }

        $level = ob_get_level();
        ob_start();

        try {
            $scope = function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                $raw = $this->raw(...);
                require $__file;
            };
            $scope($file, $data);
        } catch (\Throwable $error) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $error;
        }

        if ($this->open !== []) {
            $unclosed = implode(', ', $this->open);

            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw new TemplateError(sprintf('Section "%s" was started but never ended.', $unclosed));
        }

        return (string) ob_get_clean();
    }

    /**
     * @internal
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    public function pendingLayout(): ?array
    {
        return $this->layout === null ? null : [$this->layout, $this->layoutData];
    }

    /**
     * Sections for the layout: everything known so far, with "content" set to this
     * template's own "content" section or else to its output.
     *
     * @internal
     * @return array<string, string>
     */
    public function sectionsFor(string $output): array
    {
        return [...$this->sections, 'content' => $this->own['content'] ?? $output];
    }

    private static function html(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
