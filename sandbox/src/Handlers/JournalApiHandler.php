<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Layers\JsonErrors;
use App\Layers\ServerTiming;
use App\Records\Post;
use App\Records\PostRepository;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Core\Http\Routing\Urls;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The journal as JSON: the same repository, a different output. Errors here are JSON too,
 * because the core error page answers in JSON when the client asks for it.
 */
#[Prefix('/api/naplo', name: 'api.journal.', middleware: [ServerTiming::class, JsonErrors::class])]
final readonly class JournalApiHandler
{
    public function __construct(
        private PostRepository $posts,
        private Responses $responses,
        private Urls $urls,
    ) {
    }

    #[Get('/', name: 'index')]
    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $page = $this->posts->page(JournalHandler::pageNumber($request));
        $link = fn (int $number): string => $this->urls->route('api.journal.index', ['oldal' => $number]);

        return $this->responses->json([
            'data' => array_map(fn (Post $post): array => $this->item($post), $page->items),
            'meta' => ['page' => $page->page, 'per_page' => $page->perPage, 'total' => $page->total, 'last_page' => $page->lastPage()],
            'links' => [
                'prev' => $page->hasPrevious() ? $link($page->page - 1) : null,
                'next' => $page->hasNext() ? $link($page->page + 1) : null,
            ],
        ]);
    }

    #[Get('/{slug:[a-z0-9-]+}', name: 'post')]
    public function post(string $slug): ResponseInterface
    {
        $post = $this->posts->find($slug) ?? throw new NotFound('Nincs ilyen bejegyzés.');

        return $this->responses->json(['data' => $this->item($post, withBody: true)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function item(Post $post, bool $withBody = false): array
    {
        return [
            ...$post->toArray($withBody),
            'url' => $this->urls->route('journal.post', ['slug' => $post->slug]),
            'api_url' => $this->urls->route('api.journal.post', ['slug' => $post->slug]),
        ];
    }
}
