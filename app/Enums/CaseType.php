<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CaseType: string implements HasLabel
{
    case Lead = 'lead';
    case Issue = 'issue';
    case Task = 'task';

    public function getLabel(): string
    {
        return match ($this) {
            self::Lead => 'Lead',
            self::Issue => 'Issue',
            self::Task => 'Task',
        };
    }
}
