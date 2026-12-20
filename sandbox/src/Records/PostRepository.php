<?php

declare(strict_types=1);

namespace App\Records;

use Kalyx\Core\Paths;

/**
 * Posts from content/posts/*.php, newest first. Each file returns one array.
 * When kalyx-db is ready, only this class changes.
 */
final class PostRepository
{
    /** @var list<Post>|null */
    private ?array $posts = null;

    public function __construct(private readonly Paths $paths)
    {
    }

    /**
     * @return list<Post>
     */
    public function all(): array
    {
        return $this->posts ??= $this->load();
    }

    public function find(string $slug): ?Post
    {
        foreach ($this->all() as $post) {
            if ($post->slug === $slug) {
                return $post;
            }
        }

        return null;
    }

    /**
     * @return list<Post>
     */
    public function tagged(string $tag): array
    {
        return array_values(array_filter($this->all(), static fn (Post $post): bool => in_array($tag, $post->tags, true)));
    }

    /**
     * Every tag with its number of posts, most used first.
     *
     * @return array<string, int>
     */
    public function tags(): array
    {
        $counts = [];

        foreach ($this->all() as $post) {
            foreach ($post->tags as $tag) {
                $counts[$tag] = ($counts[$tag] ?? 0) + 1;
            }
        }

        arsort($counts);

        return $counts;
    }

    /**
     * The newer and the older neighbour of a post.
     *
     * @return array{newer: ?Post, older: ?Post}
     */
    public function neighbours(Post $post): array
    {
        $posts = $this->all();
        $index = array_search($post, $posts, true);

        return [
            'newer' => is_int($index) ? ($posts[$index - 1] ?? null) : null,
            'older' => is_int($index) ? ($posts[$index + 1] ?? null) : null,
        ];
    }

    /**
     * @return list<Post>
     */
    private function load(): array
    {
        $posts = [];

        foreach (glob($this->paths->root('content/posts/*.php')) ?: [] as $file) {
            /** @var array{title: string, published: string, excerpt: string, body: string, tags: list<string>} $data */
            $data = require $file;

            $posts[] = new Post(
                basename($file, '.php'),
                $data['title'],
                new \DateTimeImmutable($data['published'], new \DateTimeZone('Europe/Budapest')),
                $data['excerpt'],
                $data['body'],
                $data['tags'],
            );
        }

        usort($posts, static fn (Post $a, Post $b): int => $b->published <=> $a->published);

        return $posts;
    }
}
