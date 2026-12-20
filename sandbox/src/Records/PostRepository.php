<?php

declare(strict_types=1);

namespace App\Records;

use Kalyx\Db\Database;
use Kalyx\Db\Query\Query;
use Kalyx\Db\Rows;

/**
 * The journal posts, from the posts and post_tags tables. Tags are loaded for a whole list
 * of posts in one extra query, never one query per post.
 */
final readonly class PostRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * @return list<Post>
     */
    public function all(): array
    {
        return $this->load($this->posts());
    }

    public function find(string $slug): ?Post
    {
        return $this->load($this->posts()->where('slug', $slug))[0] ?? null;
    }

    /**
     * @return list<Post>
     */
    public function tagged(string $tag): array
    {
        return $this->load($this->posts()->whereIn('id', $this->db->table('post_tags')->select('post_id')->where('tag', $tag)));
    }

    /**
     * Every tag with its number of posts, most used first.
     *
     * @return array<string, int>
     */
    public function tags(): array
    {
        $counts = [];

        foreach ($this->db->table('post_tags')->select('tag', new \Kalyx\Db\Raw('COUNT(*) AS posts'))->groupBy('tag')->orderByDesc('posts')->orderBy('tag')->get() as $row) {
            $counts[(string) $row['tag']] = (int) $row['posts'];
        }

        return $counts;
    }

    /**
     * The newer and the older neighbour of a post.
     *
     * @return array{newer: ?Post, older: ?Post}
     */
    public function neighbours(Post $post): array
    {
        $published = $post->published->format('Y-m-d H:i:s');
        $newer = $this->db->table('posts')->where('published_at', '>', $published)->orderBy('published_at')->limit(1);
        $older = $this->db->table('posts')->where('published_at', '<', $published)->orderByDesc('published_at')->limit(1);

        return [
            'newer' => $this->load($newer)[0] ?? null,
            'older' => $this->load($older)[0] ?? null,
        ];
    }

    private function posts(): Query
    {
        return $this->db->table('posts')->orderByDesc('published_at');
    }

    /**
     * @return list<Post>
     */
    private function load(Query $query): array
    {
        $rows = $query->get();

        if ($rows === []) {
            return [];
        }

        $tags = Rows::groupBy(
            $this->db->table('post_tags')->whereIn('post_id', Rows::pluck($rows, 'id'))->orderBy('tag')->get(),
            'post_id',
        );

        return array_map(
            static fn (array $row): Post => Post::fromRow($row, array_map(
                static fn (array $tag): string => (string) $tag['tag'],
                $tags[(int) $row['id']] ?? [],
            )),
            $rows,
        );
    }
}
