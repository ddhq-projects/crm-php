<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContactsRelationManager extends RelationManager
{
    protected static ?bool $isLazyLoaded = false;

    protected static string $relationship = 'contacts';

    protected static ?string $title = 'Contacts';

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
                TextColumn::make('phone')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Contact $record): string => ContactResource::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('name');
    }
}
