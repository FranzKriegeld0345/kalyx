<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Records\Comment;
use App\Records\CommentRepository;
use App\Records\Post as JournalPost;
use App\Records\PostRepository;
use App\Support\Form;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Post;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Security\RateLimit\RateLimit;
use Kalyx\Security\Session\Session;
use Kalyx\Security\Signer;
use Kalyx\View\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Writing a comment. The form is a page of its own, so people who only read get no cookie.
 *
 * Against bots: a hidden field that people leave empty, and a signed token that says when the
 * form was opened. A bot gets the same answer as everybody else, but nothing is saved.
 */
#[Prefix('/naplo/{slug:[a-z0-9-]+}/hozzaszolas', name: 'journal.comment.')]
final readonly class JournalCommentHandler
{
    private const string PURPOSE = 'comment-form';
    private const int FASTEST = 3;

    public function __construct(
        private PostRepository $posts,
        private CommentRepository $comments,
        private Responses $responses,
        private Session $session,
        private Signer $signer,
        private Urls $urls,
    ) {
    }

    #[Get('/', name: 'form')]
    public function form(string $slug): View
    {
        return $this->show($this->find($slug));
    }

    #[Post('/', name: 'save'), RateLimit(5, 600)]
    public function save(string $slug, ServerRequestInterface $request): View|ResponseInterface
    {
        $post = $this->find($slug);
        $name = Form::text($request, 'name');
        $body = Form::text($request, 'body');
        $opened = $this->signer->open(self::PURPOSE, Form::text($request, 'opened'));

        $errors = array_filter([
            'name' => match (true) {
                $name === '' => 'Írd be a neved.',
                mb_strlen($name) > Comment::NAME_LENGTH => sprintf('A név legfeljebb %d karakter lehet.', Comment::NAME_LENGTH),
                default => null,
            },
            'body' => match (true) {
                $body === '' => 'Írj valamit a hozzászólásba.',
                mb_strlen($body) > Comment::BODY_LENGTH => sprintf('A hozzászólás legfeljebb %d karakter lehet.', Comment::BODY_LENGTH),
                default => null,
            },
            'form' => $opened === null || ($opened['post'] ?? null) !== $post->id ? 'Az űrlap lejárt. Küldd el még egyszer.' : null,
        ]);

        if ($errors !== [] || $opened === null) {
            return $this->show($post, $name, $body, $errors, isset($errors['form']) ? null : Form::text($request, 'opened'));
        }

        $at = $opened['at'] ?? null;

        if (Form::text($request, 'website') === '' && is_int($at) && time() - $at >= self::FASTEST) {
            $this->comments->add($post, $name, $body);
        }

        $this->session->flash('comment', 'Köszönöm! A hozzászólásod jóváhagyás után jelenik meg.');

        return $this->responses->redirect($this->urls->route('journal.post', ['slug' => $post->slug]) . '#hozzaszolasok', 303);
    }

    /** @param array<string, string> $errors */
    private function show(JournalPost $post, string $name = '', string $body = '', array $errors = [], ?string $opened = null): View
    {
        return new View('journal/comment', [
            'title' => 'Hozzászólás: ' . $post->title,
            'post' => $post,
            'name' => $name,
            'body' => $body,
            'errors' => $errors,
            'opened' => $opened ?? $this->signer->sign(self::PURPOSE, ['post' => $post->id, 'at' => time()], 7200),
        ], $errors === [] ? 200 : 422, ['X-Robots-Tag' => 'noindex']);
    }

    private function find(string $slug): JournalPost
    {
        return $this->posts->find($slug) ?? throw new NotFound();
    }
}
