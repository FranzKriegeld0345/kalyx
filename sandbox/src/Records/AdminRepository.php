<?php

declare(strict_types=1);

namespace App\Records;

use Kalyx\Db\Database;
use Kalyx\Security\Auth\Identity;
use Kalyx\Security\Auth\Users;

final readonly class AdminRepository implements Users
{
    public function __construct(private Database $db)
    {
    }

    public function byId(string $id): ?Admin
    {
        return $this->from($this->db->table('admins')->where('id', (int) $id)->first());
    }

    public function byLogin(string $login): ?Admin
    {
        return $this->from($this->db->table('admins')->where('login', $login)->first());
    }

    public function savePasswordHash(Identity $user, string $hash): void
    {
        $this->db->table('admins')->where('id', $user->identityId())->update([
            'password_hash' => $hash,
            'updated_at' => new \DateTimeImmutable(),
        ]);
    }

    /** Make an admin, or give an existing one a new password. */
    public function save(string $login, #[\SensitiveParameter] string $hash): void
    {
        $now = new \DateTimeImmutable();
        $this->db->table('admins')->upsert(
            ['login' => $login, 'password_hash' => $hash, 'created_at' => $now, 'updated_at' => $now],
            ['login'],
            ['password_hash', 'updated_at'],
        );
    }

    /** @param array<string, mixed>|null $row */
    private function from(?array $row): ?Admin
    {
        if ($row === null || !is_numeric($row['id']) || !is_string($row['login']) || !is_string($row['password_hash'])) {
            return null;
        }

        return new Admin((int) $row['id'], $row['login'], $row['password_hash']);
    }
}
