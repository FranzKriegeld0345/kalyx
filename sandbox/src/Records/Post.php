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
        public string $slug,
        public string $title,
        public \DateTimeImmutable $published,
        public string $excerpt,
        public string $body,
        public array $tags,
    ) {
    }

    /** Minutes to read, at about 200 words a minute. */
    public function readingMinutes(): int
    {
        return max(1, (int) round(str_word_count(strip_tags($this->body), 0, 'áéíóöőúüűÁÉÍÓÖŐÚÜŰ') / 200));
    }
}
