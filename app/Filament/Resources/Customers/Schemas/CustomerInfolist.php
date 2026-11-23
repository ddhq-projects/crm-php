<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use App\Support\CaseTerminology;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Customer')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('company')
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label('Email address')
                            ->placeholder('—'),
                        TextEntry::make('phone')
                            ->placeholder('—'),
                        TextEntry::make('cases_count')
                            ->label(CaseTerminology::plural())
                            ->state(fn (Customer $record): int => $record->cases()->count()),
                        TextEntry::make('open_amount')
                            ->label('Open '.CaseTerminology::lowerSingular().' value')
                            ->money('USD')
                            ->state(fn (Customer $record): float => (float) $record->cases()->open()->sum('amount')),
                        TextEntry::make('notes')
                            ->placeholder('No notes yet.')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->dateTime('M j, Y g:i A'),
                        TextEntry::make('updated_at')
                            ->dateTime('M j, Y g:i A'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
