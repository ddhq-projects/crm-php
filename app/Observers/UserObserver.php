<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use App\Support\HookManager;

final class UserObserver
{
    public function __construct(private readonly HookManager $hooks) {}

    public function created(User $user): void
    {
        $this->hooks->dispatch('user.created', $user);
    }

    public function updated(User $user): void
    {
        $this->hooks->dispatch('user.updated', $user, $user->getOriginal());
    }

    public function deleted(User $user): void
    {
        $this->hooks->dispatch('user.deleted', $user);
    }
}
