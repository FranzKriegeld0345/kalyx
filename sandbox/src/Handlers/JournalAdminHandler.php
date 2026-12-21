<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Records\Comment;
use App\Records\CommentRepository;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Post;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Security\Access\Can;
use Kalyx\Security\Access\Gate;
use Kalyx\Security\Auth\SignedIn;
use Kalyx\Security\Session\Session;
use Kalyx\View\View;
use Psr\Http\Message\ResponseInterface;

/**
 * Moderating the comments.
 */
#[Prefix('/naplo/admin', name: 'journal.admin.'), SignedIn, Can('moderate', Comment::class)]
final readonly class JournalAdminHandler
{
    public function __construct(
        private CommentRepository $comments,
        private Gate $gate,
        private Responses $responses,
        private Session $session,
        private Urls $urls,
    ) {
    }

    #[Get('/', name: 'index')]
    public function index(): View
    {
        return new View('journal/admin', [
            'title' => 'Hozzászólások',
            'waiting' => $this->comments->waiting(),
            'approved' => $this->comments->latest(),
            'message' => $this->session->flashed('admin'),
        ]);
    }

    #[Post('/hozzaszolas/{id:\d+}/jovahagyas', name: 'approve')]
    public function approve(int $id): ResponseInterface
    {
        $comment = $this->comments->find($id) ?? throw new NotFound();
        $this->gate->authorize('approve', $comment);
        $this->comments->approve($comment);

        return $this->back('A hozzászólás megjelent.');
    }

    #[Post('/hozzaszolas/{id:\d+}/torles', name: 'delete')]
    public function delete(int $id): ResponseInterface
    {
        $comment = $this->comments->find($id) ?? throw new NotFound();
        $this->gate->authorize('delete', $comment);
        $this->comments->delete($comment);

        return $this->back('A hozzászólást töröltem.');
    }

    private function back(string $message): ResponseInterface
    {
        $this->session->flash('admin', $message);

        return $this->responses->redirect($this->urls->route('journal.admin.index'), 303);
    }
}
