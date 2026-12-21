<?php

declare(strict_types=1);

namespace App\Records;

/**
 * One journal post. Read-only; the body is trusted HTML written by the author.
 */
final readonly class Post
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public \DateTimeImmutable $published,
        public string $excerpt,
        public string $body,
        public array $tags,
        public int $views = 0,
    ) {
    }

    /**
     * @param array<string, mixed> $row A row of the posts table.
     * @param list<string> $tags
     */
    public static function fromRow(array $row, array $tags): self
    {
        return new self(
            self::int($row['id'] ?? null),
            self::text($row['slug'] ?? null),
            self::text($row['title'] ?? null),
            new \DateTimeImmutable(self::text($row['published_at'] ?? null)),
            self::text($row['excerpt'] ?? null),
            self::text($row['body'] ?? null),
            $tags,
            self::int($row['views'] ?? 0),
        );
    }

    /** Minutes to read, at about 200 words a minute. */
    public function readingMinutes(): int
    {
        return max(1, (int) round(str_word_count(strip_tags($this->body), 0, 'áéíóöőúüűÁÉÍÓÖŐÚÜŰ') / 200));
    }

    /** Waiting for its publication time. */
    public function isScheduled(?\DateTimeImmutable $now = null): bool
    {
        return $this->published > ($now ?? new \DateTimeImmutable());
    }

    /**
     * For the JSON API.
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $withBody = false): array
    {
        $data = [
            'slug' => $this->slug,
            'title' => $this->title,
            'published' => $this->published->format(DATE_ATOM),
            'excerpt' => $this->excerpt,
            'tags' => $this->tags,
            'views' => $this->views,
            'reading_minutes' => $this->readingMinutes(),
        ];

        return $withBody ? [...$data, 'body_html' => $this->body] : $data;
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
