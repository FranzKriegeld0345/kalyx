<?php

declare(strict_types=1);

namespace App\Records;

use Kalyx\Security\Auth\Identity;

/**
 * Someone who may moderate the journal. Made with `kalyx journal:admin`, never on the web.
 */
final readonly class Admin implements Identity
{
    public function __construct(
        public int $id,
        public string $login,
        #[\SensitiveParameter] private string $passwordHash,
    ) {
    }

    public function identityId(): int
    {
        return $this->id;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }
}
