<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases\Tables;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Enums\CaseType;
use App\Models\CrmCase;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CrmCasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn (CrmCase $record): string => $record->kind->getLabel())
                    ->wrap(),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->placeholder('—')
                    ->description(fn (CrmCase $record): string => $record->customer?->company ?: ''),
                TextColumn::make('assignee.name')
                    ->label('Assignee')
                    ->searchable()
                    ->placeholder('Unassigned'),
                TextColumn::make('contacts_count')
                    ->label('Contacts')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('priority')
                    ->badge()
                    ->formatStateUsing(fn (CasePriority $state): string => $state->getLabel())
                    ->sortable(),
                TextColumn::make('due_date')
                    ->date('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                SelectColumn::make('status')
                    ->options(CaseStatus::class)
                    ->label('Status'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->label('Type')
                    ->options(CaseType::class),
                SelectFilter::make('status')
                    ->options(CaseStatus::class),
                SelectFilter::make('priority')
                    ->options(CasePriority::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
