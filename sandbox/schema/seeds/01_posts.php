<?php

declare(strict_types=1);

use Kalyx\Core\Paths;
use Kalyx\Db\Connection;
use Kalyx\Db\Database;

/**
 * The posts are written as files in content/posts; this copies them into the database.
 * Runs on every deploy: posts are updated by slug, tags replaced, removed files deleted.
 */
return static function (Database $db, Paths $paths): void {
    $db->transaction(static function (Connection $db) use ($paths): void {
        $now = new DateTimeImmutable();
        $slugs = [];

        foreach (glob($paths->root('content/posts/*.php')) ?: [] as $file) {
            /** @var array{title: string, published: string, excerpt: string, body: string, tags: list<string>} $post */
            $post = require $file;
            $slug = basename($file, '.php');
            $slugs[] = $slug;

            $db->table('posts')->upsert([
                'slug' => $slug,
                'title' => $post['title'],
                'excerpt' => $post['excerpt'],
                'body' => $post['body'],
                'published_at' => new DateTimeImmutable($post['published']),
                'created_at' => $now,
                'updated_at' => $now,
            ], ['slug'], ['title', 'excerpt', 'body', 'published_at', 'updated_at']);

            $id = $db->table('posts')->where('slug', $slug)->value('id');
            $db->table('post_tags')->where('post_id', $id)->delete();

            if ($post['tags'] !== []) {
                $db->table('post_tags')->insert(array_map(
                    static fn (string $tag): array => ['post_id' => $id, 'tag' => $tag],
                    $post['tags'],
                ));
            }
        }

        $slugs === []
            ? $db->table('posts')->everyRow()->delete()
            : $db->table('posts')->whereNotIn('slug', $slugs)->delete();
    });
};
