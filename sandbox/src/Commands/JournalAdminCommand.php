<?php

declare(strict_types=1);

namespace App\Commands;

use App\Records\AdminRepository;
use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;
use Kalyx\Security\Auth\Passwords;

#[Command('journal:admin', 'Add an admin for the journal, or change the password of one')]
final readonly class JournalAdminCommand
{
    private const int SHORTEST = 12;

    public function __construct(private AdminRepository $admins, private Passwords $passwords)
    {
    }

    public function __invoke(Output $output, #[Argument('Name for signing in')] string $login): void
    {
        $login = mb_strtolower(trim($login));

        if ($login === '' || mb_strlen($login) > 60) {
            throw new CommandFailed('The name is 1 to 60 characters long.');
        }

        // Asked for, not an option: options end up in the shell history.
        $password = $output->secret(sprintf('Password (at least %d characters)', self::SHORTEST));

        if (mb_strlen($password) < self::SHORTEST || strlen($password) > Passwords::MAX_BYTES) {
            throw new CommandFailed(sprintf('Use %d characters or more, and at most %d bytes.', self::SHORTEST, Passwords::MAX_BYTES));
        }

        if (!hash_equals($password, $output->secret('Once more'))) {
            throw new CommandFailed('The two passwords are different.');
        }

        $this->admins->save($login, $this->passwords->hash($password));
        $output->success(sprintf('"%s" can sign in at /naplo/belepes.', $login));
    }
}
