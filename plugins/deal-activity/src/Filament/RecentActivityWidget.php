<?php

declare(strict_types=1);

namespace DealActivity\Filament;

use App\Plugins\PluginManager;
use DealActivity\Models\Activity;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentActivityWidget extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (auth()->user()?->isStaff() ?? false)
            && app(PluginManager::class)->enabled('deal-activity');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Activity::query()->latest('id')->limit(5))
            ->columns([
                TextColumn::make('message')
                    ->label('Recent activity')
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('M j, g:i A')
                    ->alignEnd(),
            ])
            ->paginated(false)
            ->defaultSort('id', 'desc');
    }
}
