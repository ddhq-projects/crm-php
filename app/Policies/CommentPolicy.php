<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Relaticle\Comments\Models\Comment;
use Relaticle\Comments\Policies\CommentPolicy as BaseCommentPolicy;

/**
 * Discussion rules: staff may read and write, authors own their comments and
 * an administrator can moderate anybody's.
 */
final class CommentPolicy extends BaseCommentPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->isStaff($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->isStaff($user);
    }

    public function update(Authenticatable $user, Comment $comment): bool
    {
        if (! $this->isStaff($user)) {
            return false;
        }

        return $this->isAuthor($user, $comment) || $this->isAdmin($user);
    }

    public function delete(Authenticatable $user, Comment $comment): bool
    {
        if (! $this->isStaff($user)) {
            return false;
        }

        return $this->isAuthor($user, $comment) || $this->isAdmin($user);
    }

    public function reply(Authenticatable $user, Comment $comment): bool
    {
        return $this->isStaff($user) && $comment->canReply();
    }

    public function pin(Authenticatable $user, Comment $comment): bool
    {
        return $this->isAdmin($user);
    }

    private function isStaff(Authenticatable $user): bool
    {
        return $user instanceof User && $user->isStaff();
    }

    private function isAdmin(Authenticatable $user): bool
    {
        return $user instanceof User && $user->isAdmin();
    }

    private function isAuthor(Authenticatable $user, Comment $comment): bool
    {
        return $user->getKey() === $comment->commenter_id
            && $user->getMorphClass() === $comment->commenter_type;
    }
}
