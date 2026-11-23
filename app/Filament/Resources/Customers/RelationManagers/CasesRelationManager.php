<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\CrmCases\CrmCaseResource;
use App\Models\CrmCase;
use App\Support\CaseTerminology;
use Filament\Actions\Action;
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
                TextColumn::make('kind')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('assignee.name')
                    ->label('Assignee')
                    ->placeholder('Unassigned'),
                TextColumn::make('amount')
                    ->money('USD'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (CrmCase $record): string => CrmCaseResource::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
