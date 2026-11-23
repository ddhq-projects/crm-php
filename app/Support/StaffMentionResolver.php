<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Relaticle\Comments\Contracts\MentionResolver;

/**
 * @mentions never reach a client role, an inactive user or a user without a
 * password: only active staff can be mentioned.
 */
final class StaffMentionResolver implements MentionResolver
{
    /**
     * @return Collection<int, Model>
     */
    public function search(string $query): Collection
    {
        return User::query()
            ->mentionable()
            ->where('name', 'like', "%{$query}%")
            ->orderBy('name')
            ->limit(5)
            ->get();
    }

    /**
     * @param  array<int, string>  $names
     * @return Collection<int, Model>
     */
    public function resolveByNames(array $names): Collection
    {
        return User::query()
            ->mentionable()
            ->whereIn('name', $names)
            ->get();
    }
}
