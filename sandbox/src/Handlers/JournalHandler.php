<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Records\PostRepository;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\View\View;

/**
 * The journal: a small, real site on Kalyx.
 */
#[Prefix('/naplo', name: 'journal.')]
final readonly class JournalHandler
{
    public function __construct(private PostRepository $posts)
    {
    }

    #[Get('/', name: 'index')]
    public function index(): View
    {
        return new View('journal/index', [
            'posts' => $this->posts->all(),
            'tags' => $this->posts->tags(),
        ]);
    }

    #[Get('/cimke/{tag}', name: 'tag')]
    public function tag(string $tag): View
    {
        $posts = $this->posts->tagged($tag);

        if ($posts === []) {
            throw new NotFound();
        }

        return new View('journal/tag', [
            'title' => '#' . $tag,
            'tag' => $tag,
            'posts' => $posts,
        ]);
    }

    #[Get('/rolam', name: 'about')]
    public function about(): View
    {
        return new View('journal/about', ['title' => 'Rólam']);
    }

    #[Get('/feed.xml', name: 'feed')]
    public function feed(): View
    {
        return new View('journal/feed', ['posts' => $this->posts->all()], headers: [
            'Content-Type' => 'application/atom+xml; charset=utf-8',
        ]);
    }

    /** Last, so /naplo/rolam and /naplo/feed.xml are matched first. */
    #[Get('/{slug:[a-z0-9-]+}', name: 'post')]
    public function post(string $slug): View
    {
        $post = $this->posts->find($slug) ?? throw new NotFound();

        return new View('journal/post', [
            'title' => $post->title,
            'description' => $post->excerpt,
            'post' => $post,
            ...$this->posts->neighbours($post),
        ]);
    }
}
