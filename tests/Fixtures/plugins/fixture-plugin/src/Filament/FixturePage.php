<?php

declare(strict_types=1);

namespace FixturePlugin\Filament;

use App\Plugins\PluginManager;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class FixturePage extends Page
{
    protected static ?string $slug = 'fixture-page';

    protected static ?string $navigationLabel = 'Fixture';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected string $view = 'fixture::admin-page';

    public static function canAccess(): bool
    {
        return (auth()->user()?->isStaff() ?? false)
            && app(PluginManager::class)->enabled('fixture-plugin');
    }
}
