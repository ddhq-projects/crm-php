<?php

declare(strict_types=1);

namespace App\Filament\Settings\Resources\Users\Schemas;

use App\Support\CaseTerminology;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('User')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->label('Email address'),
                        TextEntry::make('role')
                            ->badge(),
                        TextEntry::make('active')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive'),
                        TextEntry::make('assigned_cases_count')
                            ->label('Assigned '.CaseTerminology::lowerPlural()),
                        TextEntry::make('created_at')
                            ->dateTime('M j, Y g:i A'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
