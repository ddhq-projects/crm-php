<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\Schemas;

use App\Models\Contact;
use App\Support\CaseTerminology;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Contact')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('customer.name')
                            ->label('Customer')
                            ->placeholder('—'),
                        TextEntry::make('job_title')
                            ->label('Job title')
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label('Email address')
                            ->placeholder('—'),
                        TextEntry::make('phone')
                            ->placeholder('—'),
                        TextEntry::make('cases')
                            ->label('Linked '.CaseTerminology::lowerPlural())
                            ->state(fn (Contact $record): string => $record->cases->pluck('title')->join(', ') ?: 'No linked '.CaseTerminology::lowerPlural()),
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
