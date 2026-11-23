<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Support\CaseTerminology;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CasesRelationManager extends RelationManager
{
    protected static ?bool $isLazyLoaded = false;

    protected static string $relationship = 'cases';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return CaseTerminology::plural();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->placeholder('—'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectSearchColumns(['title'])
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
