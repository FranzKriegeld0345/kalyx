<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Layers\ServerTiming;
use App\Records\CommentRepository;
use App\Records\PostRepository;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Security\Session\Session;
use Kalyx\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The journal: a small, real site on Kalyx.
 *
 * The fixed paths (kereses, archivum, rolam, feed.xml, cimke/…) come before the post route,
 * because a post slug could look the same.
 */
#[Prefix('/naplo', name: 'journal.', middleware: [ServerTiming::class])]
final readonly class JournalHandler
{
    public function __construct(
        private PostRepository $posts,
        private CommentRepository $comments,
        private Session $session,
    ) {
    }

    #[Get('/', name: 'index')]
    public function index(ServerRequestInterface $request): View
    {
        $page = $this->posts->page(self::pageNumber($request));

        if ($page->page > $page->lastPage()) {
            throw new NotFound();
        }

        return new View('journal/index', [
            'title' => $page->page > 1 ? $page->page . '. oldal' : null,
            'page' => $page,
            'tags' => $this->posts->tags(),
            'popular' => $this->posts->popular(),
        ]);
    }

    #[Get('/kereses', name: 'search')]
    public function search(ServerRequestInterface $request): View
    {
        $query = $request->getQueryParams()['q'] ?? '';
        $query = is_string($query) ? trim(mb_substr($query, 0, 100)) : '';
        $words = PostRepository::words($query);

        return new View('journal/search', [
            'title' => $query === '' ? 'Keresés' : 'Keresés: ' . $query,
            'query' => $query,
            'searched' => $words !== [],
            'page' => $words === [] ? null : $this->posts->search($query, self::pageNumber($request)),
        ], headers: ['X-Robots-Tag' => 'noindex']);
    }

    #[Get('/archivum', name: 'archive')]
    public function archive(): View
    {
        return new View('journal/archive', ['title' => 'Archívum', 'months' => $this->posts->archive()]);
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
        return new View('journal/feed', ['posts' => $this->posts->latest()], headers: [
            'Content-Type' => 'application/atom+xml; charset=utf-8',
        ]);
    }

    #[Get('/{slug:[a-z0-9-]+}', name: 'post')]
    public function post(string $slug, ServerRequestInterface $request): View
    {
        $post = $this->posts->find($slug) ?? throw new NotFound();

        // HEAD requests (link checkers, previews) are not readers.
        if ($request->getMethod() === 'GET') {
            $this->posts->recordView($post);
        }

        return new View('journal/post', [
            'title' => $post->title,
            'description' => $post->excerpt,
            'post' => $post,
            'views' => $post->views + ($request->getMethod() === 'GET' ? 1 : 0),
            'comments' => $this->comments->of($post),
            'message' => $this->session->flashed('comment'),
            'related' => $this->posts->related($post),
            ...$this->posts->neighbours($post),
        ]);
    }

    /** ?oldal=2; anything that is not a positive whole number means the first page. */
    public static function pageNumber(ServerRequestInterface $request): int
    {
        $page = filter_var($request->getQueryParams()['oldal'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);

        return is_int($page) ? $page : 1;
    }
}
