<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Support\Form;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Post;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Security\Auth\Auth;
use Kalyx\View\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Prefix('/naplo', name: 'journal.')]
final readonly class JournalSignInHandler
{
    public function __construct(private Auth $auth, private Responses $responses, private Urls $urls)
    {
    }

    #[Get('/belepes', name: 'sign-in')]
    public function form(): View|ResponseInterface
    {
        return $this->auth->check() ? $this->responses->redirect($this->urls->route('journal.admin.index')) : $this->show();
    }

    #[Post('/belepes', name: 'sign-in.check')]
    public function signIn(ServerRequestInterface $request): View|ResponseInterface
    {
        $login = Form::text($request, 'login');
        $body = $request->getParsedBody();
        // Not through Form::text(): a password may start or end with a space.
        $password = is_array($body) && is_string($body['password'] ?? null) ? $body['password'] : '';

        if ($this->auth->attempt($request, $login, $password) === null) {
            return $this->show($login, 'Hibás név vagy jelszó.');
        }

        return $this->responses->redirect($this->auth->intended($this->urls->route('journal.admin.index')), 303);
    }

    #[Post('/kilepes', name: 'sign-out')]
    public function signOut(): ResponseInterface
    {
        $this->auth->signOut();

        return $this->responses->redirect($this->urls->route('journal.index'), 303);
    }

    private function show(string $login = '', ?string $error = null): View
    {
        return new View(
            'journal/sign-in',
            ['title' => 'Belépés', 'login' => $login, 'error' => $error],
            $error === null ? 200 : 422,
            ['X-Robots-Tag' => 'noindex'],
        );
    }
}
