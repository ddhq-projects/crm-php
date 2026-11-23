<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContactsRelationManager extends RelationManager
{
    protected static ?bool $isLazyLoaded = false;

    protected static string $relationship = 'contacts';

    protected static ?string $title = 'Linked contacts';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('job_title')
                    ->label('Job title')
                    ->placeholder('—'),
                TextColumn::make('email')
                    ->label('Email address')
                    ->placeholder('—'),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->placeholder('—'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'email'])
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->defaultSort('name');
    }
}
