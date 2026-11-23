<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases\Schemas;

use App\Models\CrmCase;
use App\Support\CaseTerminology;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Relaticle\ActivityLog\Filament\Infolists\Components\ActivityLog;

class CrmCaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make(CaseTerminology::singular())
                    ->schema([
                        TextEntry::make('title')
                            ->columnSpanFull(),
                        TextEntry::make('kind')
                            ->label('Type')
                            ->badge(),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('priority')
                            ->badge(),
                        TextEntry::make('amount')
                            ->money('USD'),
                        TextEntry::make('customer.name')
                            ->label('Customer')
                            ->placeholder('—'),
                        TextEntry::make('assignee.name')
                            ->label('Assignee')
                            ->placeholder('Unassigned'),
                        TextEntry::make('due_date')
                            ->date('M j, Y')
                            ->placeholder('—'),
                        TextEntry::make('contacts')
                            ->label('Linked contacts')
                            ->state(fn (CrmCase $record): string => $record->contacts->pluck('name')->join(', ') ?: 'No linked contacts'),
                        TextEntry::make('description')
                            ->placeholder('No description yet.')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->dateTime('M j, Y g:i A'),
                        TextEntry::make('updated_at')
                            ->dateTime('M j, Y g:i A'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Timeline')
                    ->description('Changes, status moves and comments, newest first.')
                    ->schema([
                        ActivityLog::make('activity')
                            ->hiddenLabel()
                            ->perPage(10)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
