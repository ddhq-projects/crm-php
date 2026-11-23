<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

final class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->isStaff();
    }
}
