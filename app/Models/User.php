<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Relaticle\Comments\Concerns\CanComment;
use Relaticle\Comments\Contracts\Commentator;

#[Fillable(['name', 'email', 'role', 'active', 'locale', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements Commentator, FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use CanComment;

    use HasFactory, Notifiable;

    /**
     * Cases assigned to this user.
     *
     * @return HasMany<CrmCase, $this>
     */
    public function assignedCases(): HasMany
    {
        return $this->hasMany(CrmCase::class, 'assignee_id');
    }

    /**
     * Only active staff with a password may open the panel. Migrated users
     * without a password stay locked out until an administrator sets one.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isStaff(),
            'settings' => $this->isAdmin(),
            default => false,
        };
    }

    public function isStaff(): bool
    {
        return $this->active
            && $this->role instanceof UserRole
            && $this->role->canAccessPanel()
            && filled($this->password);
    }

    public function isAdmin(): bool
    {
        return $this->isStaff() && $this->role === UserRole::Admin;
    }

    /**
     * Users that can be assigned to a case: active administrators and users.
     */
    public function scopeAssignable(Builder $query): void
    {
        $query->where('active', true)
            ->whereIn('role', [UserRole::Admin->value, UserRole::User->value]);
    }

    /**
     * Scope for users that may be @mentioned: active staff only.
     *
     * @param  Builder<User>  $query
     */
    public function scopeMentionable(Builder $query): void
    {
        $query->where('active', true)
            ->whereIn('role', [UserRole::Admin->value, UserRole::User->value])
            ->whereNotNull('password');
    }

    /**
     * Emails are stored lowercase and trimmed, so uniqueness is predictable.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): string => strtolower(trim((string) $value)),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'active' => 'boolean',
            'role' => UserRole::class,
            'password' => 'hashed',
        ];
    }
}
