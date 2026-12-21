<?php

declare(strict_types=1);

namespace App\Policies;

use App\Records\Admin;
use App\Records\Comment;

/**
 * Only admins moderate, and what is public already cannot be approved again.
 */
final class CommentPolicy
{
    public function moderate(Admin $admin): bool
    {
        return true;
    }

    public function approve(Admin $admin, Comment $comment): bool
    {
        return !$comment->approved;
    }

    public function delete(Admin $admin, Comment $comment): bool
    {
        return true;
    }
}
