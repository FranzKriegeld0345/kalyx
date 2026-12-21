<?php

declare(strict_types=1);

namespace App\Commands;

use App\Records\Post;
use App\Records\PostRepository;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;

#[Command('journal:stats', 'Numbers of the journal: posts, scheduled posts, views, tags')]
final readonly class JournalStatsCommand
{
    public function __construct(private PostRepository $posts)
    {
    }

    public function __invoke(Output $output, #[Option('Print JSON instead of tables')] bool $json = false): void
    {
        $stats = $this->posts->stats();
        $popular = array_map(static fn (Post $post): array => ['slug' => $post->slug, 'views' => $post->views], $this->posts->popular(5));
        $tags = $this->posts->tags();

        if ($json) {
            $output->json(['schema' => 1, ...$stats, 'popular' => $popular, 'by_tag' => $tags]);

            return;
        }

        $output->table(['Posts', 'Scheduled', 'Views', 'Tags'], [array_values($stats)]);
        $output->table(['Most read', 'Views'], array_map(static fn (array $p): array => array_values($p), $popular));
        $output->table(['Tag', 'Posts'], array_map(null, array_keys($tags), array_values($tags)));
    }
}
