<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case User = 'user';
    case Client = 'client';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::User => 'User',
            self::Client => 'Client',
        };
    }

    /**
     * Only administrators and regular users may sign in to the CRM panel.
     */
    public function canAccessPanel(): bool
    {
        return $this !== self::Client;
    }
}
