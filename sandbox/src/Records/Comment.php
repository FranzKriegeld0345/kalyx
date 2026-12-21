<?php

declare(strict_types=1);

namespace App\Records;

/**
 * A reader's comment. Plain text: templates escape it. Visible once it is approved.
 */
final readonly class Comment
{
    public const int NAME_LENGTH = 60;
    public const int BODY_LENGTH = 2000;

    public function __construct(
        public int $id,
        public string $name,
        public string $body,
        public bool $approved,
        public \DateTimeImmutable $created,
        public string $postSlug = '',
        public string $postTitle = '',
    ) {
    }
}
