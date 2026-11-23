<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Board;
use App\Models\User;

/**
 * Boards are open to the same active staff that may work with cases.
 */
final class BoardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Board $board): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Board $board): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Board $board): bool
    {
        return $user->isStaff();
    }
}
