<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CrmCase;
use App\Models\User;

final class CrmCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, CrmCase $case): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, CrmCase $case): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, CrmCase $case): bool
    {
        return $user->isStaff();
    }
}
