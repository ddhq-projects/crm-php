<?php

declare(strict_types=1);

namespace DealActivity\Filament;

use App\Plugins\PluginManager;
use DealActivity\Models\Activity;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class ActivityPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'activity';

    protected static ?string $navigationLabel = 'Activity';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|\UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 40;

    protected string $view = 'deal-activity::activity';

    public static function canAccess(): bool
    {
        return (auth()->user()?->isStaff() ?? false)
            && app(PluginManager::class)->enabled('deal-activity');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Activity::query()->latest('id')->limit(200))
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('message')
                    ->label('Description')
                    ->wrap(),
                TextColumn::make('entity')
                    ->label('Entity')
                    ->state(fn (Activity $record): string => $record->entity_type.' #'.$record->entity_id),
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('M j, Y g:i A')
                    ->sortable(),
            ])
            ->paginated(false)
            ->defaultSort('id', 'desc');
    }
}
