<?php

declare(strict_types=1);

namespace App\Filament\Settings\Pages;

use App\Models\Plugin;
use App\Plugins\PluginManager;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Throwable;

class ManagePlugins extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'plugins';

    protected static ?string $navigationLabel = 'Plugins';

    protected static ?string $title = 'Plugins';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|\UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.manage-plugins';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        $manager = app(PluginManager::class);
        $manager->synchronize();

        return $table
            ->query(Plugin::query())
            ->columns([
                TextColumn::make('name')
                    ->label('Plugin')
                    ->state(fn (Plugin $record): string => (string) ($manager->manifest($record->slug)['name'] ?? $record->slug))
                    ->description(fn (Plugin $record): string => $record->slug),
                TextColumn::make('version')
                    ->state(fn (Plugin $record): string => (string) ($manager->manifest($record->slug)['version'] ?? '0.0.0')),
                TextColumn::make('description')
                    ->state(fn (Plugin $record): string => (string) ($manager->manifest($record->slug)['description'] ?? ''))
                    ->wrap(),
                TextColumn::make('author')
                    ->state(fn (Plugin $record): string => (string) ($manager->manifest($record->slug)['author'] ?? '')),
                IconColumn::make('enabled')
                    ->boolean()
                    ->label('Enabled'),
            ])
            ->recordActions([
                Action::make('enable')
                    ->label('Enable')
                    ->icon(Heroicon::OutlinedPlay)
                    ->visible(fn (Plugin $record): bool => ! $record->enabled)
                    ->requiresConfirmation()
                    ->action(function (Plugin $record): void {
                        try {
                            app(PluginManager::class)->enable($record->slug);
                            Notification::make()->title('Plugin enabled.')->success()->send();
                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->title('Could not enable the plugin.')
                                ->body('Its activation failed and the change was rolled back.')
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('disable')
                    ->label('Disable')
                    ->icon(Heroicon::OutlinedPause)
                    ->visible(fn (Plugin $record): bool => $record->enabled)
                    ->requiresConfirmation()
                    ->action(function (Plugin $record): void {
                        app(PluginManager::class)->disable($record->slug);

                        Notification::make()->title('Plugin disabled.')->success()->send();
                    }),
            ])
            ->defaultSort('slug');
    }
}
