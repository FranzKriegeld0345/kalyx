<?php

declare(strict_types=1);

namespace App\Records;

use Kalyx\Db\Database;
use Kalyx\Db\Query\Page;
use Kalyx\Db\Query\Query;
use Kalyx\Db\Raw;
use Kalyx\Db\Rows;

/**
 * The journal posts, from the posts and post_tags tables.
 *
 * - A post with a future publication time stays hidden until then (scheduled posts).
 * - Tags are loaded for a whole list of posts in one extra query, never one per post.
 */
final readonly class PostRepository
{
    public const int PER_PAGE = 4;

    public function __construct(private Database $db)
    {
    }

    /**
     * @return Page<Post>
     */
    public function page(int $page, int $perPage = self::PER_PAGE): Page
    {
        return $this->paginate($this->published()->orderByDesc('published_at'), $page, $perPage);
    }

    /**
     * @return list<Post>
     */
    public function latest(int $limit = 20): array
    {
        return $this->load($this->published()->orderByDesc('published_at')->limit($limit));
    }

    /**
     * Every post, scheduled ones too, for the console.
     *
     * @return list<Post>
     */
    public function everything(): array
    {
        return $this->load($this->db->table('posts')->orderByDesc('published_at'));
    }

    public function find(string $slug): ?Post
    {
        return $this->load($this->published()->where('slug', $slug))[0] ?? null;
    }

    /**
     * @return list<Post>
     */
    public function tagged(string $tag): array
    {
        return $this->load($this->published()
            ->whereIn('id', $this->db->table('post_tags')->select('post_id')->where('tag', $tag))
            ->orderByDesc('published_at'));
    }

    /**
     * Posts whose title, excerpt or text contains every word of $terms.
     *
     * @return Page<Post>
     */
    public function search(string $terms, int $page): Page
    {
        $query = $this->published()->orderByDesc('published_at');

        foreach (self::words($terms) as $word) {
            $query = $query->whereContains(['title', 'excerpt', 'body'], $word);
        }

        return $this->paginate($query, $page, self::PER_PAGE);
    }

    /**
     * Every tag with its number of published posts, most used first.
     *
     * @return array<string, int>
     */
    public function tags(): array
    {
        $rows = $this->db->table('post_tags')
            ->select('tag', new Raw('COUNT(*) AS posts'))
            ->whereIn('post_id', $this->published()->select('id'))
            ->groupBy('tag')
            ->orderByDesc('posts')
            ->orderBy('tag')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[self::text($row['tag'])] = is_numeric($row['posts']) ? (int) $row['posts'] : 0;
        }

        return $counts;
    }

    /**
     * The posts by month, newest first: ['2026-12' => [Post, ...]].
     *
     * @return array<string, list<Post>>
     */
    public function archive(): array
    {
        $months = [];

        foreach ($this->load($this->published()->orderByDesc('published_at')) as $post) {
            $months[$post->published->format('Y-m')][] = $post;
        }

        return $months;
    }

    /**
     * Other posts that share the most tags with $post.
     *
     * @return list<Post>
     */
    public function related(Post $post, int $limit = 3): array
    {
        if ($post->tags === []) {
            return [];
        }

        // get() and not pluck(): pluck() would replace the select list and lose the alias.
        $ranked = Rows::pluck($this->db->table('post_tags')
            ->select('post_id', new Raw('COUNT(*) AS shared'))
            ->whereIn('tag', $post->tags)
            ->where('post_id', '!=', $post->id)
            ->whereIn('post_id', $this->published()->select('id'))
            ->groupBy('post_id')
            ->orderByDesc('shared')
            ->orderByDesc('post_id')
            ->limit($limit)
            ->get(), 'post_id');

        // Load them in one query, then put them back in the ranked order.
        $rank = array_flip(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ranked));
        $posts = $this->load($this->db->table('posts')->whereIn('id', $ranked));
        usort($posts, static fn (Post $a, Post $b): int => $rank[$a->id] <=> $rank[$b->id]);

        return $posts;
    }

    /**
     * @return list<Post>
     */
    public function popular(int $limit = 3): array
    {
        return $this->load($this->published()->where('views', '>', 0)->orderByDesc('views')->orderByDesc('published_at')->limit($limit));
    }

    /**
     * The newer and the older neighbour of a post.
     *
     * @return array{newer: ?Post, older: ?Post}
     */
    public function neighbours(Post $post): array
    {
        $published = $post->published->format('Y-m-d H:i:s');

        return [
            'newer' => $this->load($this->published()->where('published_at', '>', $published)->orderBy('published_at')->limit(1))[0] ?? null,
            'older' => $this->load($this->published()->where('published_at', '<', $published)->orderByDesc('published_at')->limit(1))[0] ?? null,
        ];
    }

    public function recordView(Post $post): void
    {
        $this->db->table('posts')->where('id', $post->id)->increment('views');
    }

    /**
     * @return array{posts: int, scheduled: int, views: int, tags: int}
     */
    public function stats(): array
    {
        $total = $this->db->table('posts')->count();
        $published = $this->published()->count();

        return [
            'posts' => $published,
            'scheduled' => $total - $published,
            'views' => (int) $this->db->table('posts')->sum('views'),
            'tags' => $this->db->table('post_tags')->distinct()->select('tag')->count(),
        ];
    }

    /**
     * Words of a search, at most five, each at least two characters.
     *
     * @return list<string>
     */
    public static function words(string $terms): array
    {
        $words = preg_split('/\s+/u', trim(mb_substr($terms, 0, 100))) ?: [];

        return array_slice(array_values(array_filter($words, static fn (string $w): bool => mb_strlen($w) >= 2)), 0, 5);
    }

    private function published(): Query
    {
        return $this->db->table('posts')->where('published_at', '<=', new \DateTimeImmutable());
    }

    /**
     * @return Page<Post>
     */
    private function paginate(Query $query, int $page, int $perPage): Page
    {
        $rows = $query->paginate($perPage, $page);

        return new Page($this->rowsToPosts($rows->items), $rows->total, $rows->perPage, $rows->page);
    }

    /**
     * @return list<Post>
     */
    private function load(Query $query): array
    {
        return $this->rowsToPosts($query->get());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Post>
     */
    private function rowsToPosts(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $tags = Rows::groupBy(
            $this->db->table('post_tags')->whereIn('post_id', Rows::pluck($rows, 'id'))->orderBy('tag')->get(),
            'post_id',
        );

        return array_map(
            static fn (array $row): Post => Post::fromRow($row, array_map(
                static fn (array $tag): string => self::text($tag['tag'] ?? null),
                $tags[is_numeric($row['id'] ?? null) ? (int) $row['id'] : 0] ?? [],
            )),
            $rows,
        );
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
