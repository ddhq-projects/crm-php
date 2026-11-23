<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases;

use App\Filament\Resources\CrmCases\Pages\CreateCrmCase;
use App\Filament\Resources\CrmCases\Pages\EditCrmCase;
use App\Filament\Resources\CrmCases\Pages\ListCrmCases;
use App\Filament\Resources\CrmCases\Pages\ViewCrmCase;
use App\Filament\Resources\CrmCases\Schemas\CrmCaseForm;
use App\Filament\Resources\CrmCases\Schemas\CrmCaseInfolist;
use App\Filament\Resources\CrmCases\Tables\CrmCasesTable;
use App\Models\CrmCase;
use App\Support\CaseTerminology;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CrmCaseResource extends Resource
{
    protected static ?string $model = CrmCase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'cases';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return CaseTerminology::plural();
    }

    public static function getModelLabel(): string
    {
        return CaseTerminology::singular();
    }

    public static function getPluralModelLabel(): string
    {
        return CaseTerminology::plural();
    }

    public static function form(Schema $schema): Schema
    {
        return CrmCaseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CrmCaseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CrmCasesTable::configure($table);
    }

    /**
     * Eager load the list relationships so the table never runs N+1 queries.
     *
     * @return Builder<CrmCase>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['customer', 'assignee'])
            ->withCount('contacts');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmCases::route('/'),
            'create' => CreateCrmCase::route('/create'),
            'view' => ViewCrmCase::route('/{record}'),
            'edit' => EditCrmCase::route('/{record}/edit'),
        ];
    }
}
