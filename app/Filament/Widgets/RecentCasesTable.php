<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\CrmCases\CrmCaseResource;
use App\Models\CrmCase;
use App\Support\CaseTerminology;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentCasesTable extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent '.CaseTerminology::lowerPlural())
            ->emptyStateHeading('No '.CaseTerminology::lowerPlural().' yet')
            ->query(
                CrmCase::query()
                    ->with(['customer', 'assignee'])
                    ->latest('updated_at')
                    ->latest('id')
                    ->limit(6),
            )
            ->columns([
                TextColumn::make('title')
                    ->searchable(false)
                    ->wrap()
                    ->url(fn (CrmCase $record): string => CrmCaseResource::getUrl('view', ['record' => $record])),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->placeholder('—'),
                TextColumn::make('assignee.name')
                    ->label('Assignee')
                    ->placeholder('Unassigned'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->alignEnd(),
            ])
            ->paginated(false);
    }
}
