<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Profile;
use App\Filament\Widgets\CaseStatusChart;
use App\Filament\Widgets\CrmStatsOverview;
use App\Filament\Widgets\RecentCasesTable;
use App\Http\Middleware\ApplyUserPreferences;
use App\Http\Middleware\SynchronizePlugins;
use App\Plugins\PluginManager;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Relaticle\Comments\CommentsPlugin;

class MainPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $plugins = app(PluginManager::class);

        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login()
            ->profile(Profile::class, isSimple: false)
            ->spa()
            ->brandName(Settings::get('brand_name', 'CRM PHP'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->plugins([
                CommentsPlugin::make(),
            ])
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
                CrmStatsOverview::class,
                CaseStatusChart::class,
                RecentCasesTable::class,
                ...$plugins->widgets(),
            ])
            ->navigationGroups([
                'CRM',
            ])
            ->userMenuItems([
                Action::make('settings')
                    ->label('Settings')
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->url(fn (): string => route('filament.settings.pages.general'))
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                SynchronizePlugins::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                ApplyUserPreferences::class,
            ]);
    }
}
