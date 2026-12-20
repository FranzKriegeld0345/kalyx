<?php

declare(strict_types=1);

namespace Kalyx\View;

/**
 * What a handler returns to show a page: a template name and its data.
 *
 *     return new View('vod/show', ['vod' => $vod]);
 *
 * The template is screens/vod/show.php. The view package turns it into a response.
 */
final readonly class View
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $name,
        public array $data = [],
        public int $status = 200,
        public array $headers = [],
    ) {
    }

    public function withStatus(int $status): self
    {
        return new self($this->name, $this->data, $status, $this->headers);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->name, $this->data, $this->status, [...$this->headers, $name => $value]);
    }
}
