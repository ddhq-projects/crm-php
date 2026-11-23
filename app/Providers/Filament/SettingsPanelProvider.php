<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Settings\Pages\ManagePlugins;
use App\Filament\Settings\Pages\Settings;
use App\Filament\Settings\Resources\Users\UserResource;
use App\Http\Middleware\ApplyUserPreferences;
use App\Http\Middleware\AuthenticateSettingsPanel;
use App\Http\Middleware\SynchronizePlugins;
use App\Plugins\PluginManager;
use App\Support\Settings as SettingStore;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class SettingsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $plugins = app(PluginManager::class);

        return $panel
            ->id('settings')
            ->path('settings')
            ->spa()
            ->brandName(SettingStore::get('brand_name', 'CRM PHP'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): View => view('filament.settings.topbar-back'),
            )
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->pages([
                Settings::class,
                ManagePlugins::class,
                ...$plugins->pages(),
            ])
            ->resources([
                UserResource::class,
            ])
            ->homeUrl(fn (): string => Settings::getUrl())
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                SynchronizePlugins::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AuthenticateSettingsPanel::class,
                ApplyUserPreferences::class,
            ]);
    }
}
