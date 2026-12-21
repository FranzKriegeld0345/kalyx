<?php

declare(strict_types=1);

namespace App\Commands;

use App\Records\Post;
use App\Records\PostRepository;
use App\Support\Dates;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;

#[Command('journal:posts', 'List the journal posts, newest first (scheduled ones too)')]
final readonly class JournalPostsCommand
{
    public function __construct(private PostRepository $posts)
    {
    }

    public function __invoke(Output $output, #[Option('Only posts with this tag')] string $tag = ''): void
    {
        $posts = $tag === '' ? $this->posts->everything() : $this->posts->tagged($tag);

        $output->table(['Date', 'Slug', 'Title', 'Min', 'Tags'], array_map(
            static fn (Post $post): array => [
                Dates::long($post->published),
                $post->slug,
                $post->title,
                $post->readingMinutes(),
                implode(', ', $post->tags),
            ],
            $posts,
        ));
        $output->line(sprintf('%d post(s).', count($posts)));
    }
}
