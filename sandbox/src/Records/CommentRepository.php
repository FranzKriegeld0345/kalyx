<?php

declare(strict_types=1);

namespace App\Records;

use Kalyx\Db\Database;
use Kalyx\Db\Query\Query;

final readonly class CommentRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return list<Comment> The approved ones, oldest first. */
    public function of(Post $post): array
    {
        return $this->load($this->query()->where('comments.post_id', $post->id)->where('comments.approved', true)->orderBy('comments.id'));
    }

    /** @return list<Comment> Waiting for a decision, oldest first. */
    public function waiting(): array
    {
        return $this->load($this->query()->where('comments.approved', false)->orderBy('comments.id')->limit(100));
    }

    /** @return list<Comment> */
    public function latest(int $limit = 20): array
    {
        return $this->load($this->query()->where('comments.approved', true)->orderByDesc('comments.id')->limit($limit));
    }

    public function find(int $id): ?Comment
    {
        return $this->load($this->query()->where('comments.id', $id))[0] ?? null;
    }

    public function add(Post $post, string $name, string $body): void
    {
        $this->db->table('comments')->insert([
            'post_id' => $post->id,
            'name' => $name,
            'body' => $body,
            'approved' => false,
            'created_at' => new \DateTimeImmutable(),
        ]);
    }

    public function approve(Comment $comment): void
    {
        $this->db->table('comments')->where('id', $comment->id)->update(['approved' => true]);
    }

    public function delete(Comment $comment): void
    {
        $this->db->table('comments')->where('id', $comment->id)->delete();
    }

    private function query(): Query
    {
        return $this->db->table('comments')
            ->join('posts', 'posts.id', '=', 'comments.post_id')
            ->select('comments.*', 'posts.slug AS post_slug', 'posts.title AS post_title');
    }

    /** @return list<Comment> */
    private function load(Query $query): array
    {
        $text = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '';

        return array_map(static fn (array $row): Comment => new Comment(
            (int) $text($row['id'] ?? null),
            $text($row['name'] ?? null),
            $text($row['body'] ?? null),
            (bool) ($row['approved'] ?? false),
            new \DateTimeImmutable($text($row['created_at'] ?? null)),
            $text($row['post_slug'] ?? null),
            $text($row['post_title'] ?? null),
        ), $query->get());
    }
}
