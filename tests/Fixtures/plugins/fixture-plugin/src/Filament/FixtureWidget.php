<?php

declare(strict_types=1);

namespace FixturePlugin\Filament;

use App\Plugins\PluginManager;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FixtureWidget extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 9;

    public static function canView(): bool
    {
        return (auth()->user()?->isStaff() ?? false)
            && app(PluginManager::class)->enabled('fixture-plugin');
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Fixture widget', 'visible'),
        ];
    }
}
