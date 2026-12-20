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
    ) {
    }

    /**
     * @param array<string, mixed> $row A row of the posts table.
     * @param list<string> $tags
     */
    public static function fromRow(array $row, array $tags): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['slug'],
            (string) $row['title'],
            new \DateTimeImmutable((string) $row['published_at']),
            (string) $row['excerpt'],
            (string) $row['body'],
            $tags,
        );
    }

    /** Minutes to read, at about 200 words a minute. */
    public function readingMinutes(): int
    {
        return max(1, (int) round(str_word_count(strip_tags($this->body), 0, 'áéíóöőúüűÁÉÍÓÖŐÚÜŰ') / 200));
    }
}
