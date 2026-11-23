<?php

declare(strict_types=1);

namespace App\Filament\Settings\Pages;

use App\Filament\Settings\Resources\Users\UserResource;
use App\Support\CaseTerminology;
use App\Support\Settings as SettingStore;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Settings extends Page
{
    protected static ?string $slug = 'general';

    protected static ?string $navigationLabel = 'General';

    protected static ?string $title = 'General settings';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'brand_name' => SettingStore::get('brand_name', 'CRM PHP'),
            'support_email' => SettingStore::get('support_email', ''),
            'default_locale' => SettingStore::get('default_locale', config('app.locale')),
            CaseTerminology::SINGULAR_KEY => SettingStore::get(CaseTerminology::SINGULAR_KEY, CaseTerminology::DEFAULT_SINGULAR),
            CaseTerminology::PLURAL_KEY => SettingStore::get(CaseTerminology::PLURAL_KEY, CaseTerminology::DEFAULT_PLURAL),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('General')
                    ->description('System-wide options used by the panel.')
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('System name')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('support_email')
                            ->label('Support email')
                            ->email()
                            ->maxLength(150),
                        Select::make('default_locale')
                            ->label('Default language')
                            ->options([
                                'en' => 'English',
                                'ru' => 'Русский',
                            ])
                            ->required()
                            ->helperText('Used when a user has no personal language preference.'),
                    ])
                    ->columns(2),
                Section::make('Record names')
                    ->description('What the company calls its working records. Links, data and integrations keep their technical names.')
                    ->schema([
                        TextInput::make(CaseTerminology::SINGULAR_KEY)
                            ->label('Record name, singular')
                            ->required()
                            ->maxLength(50)
                            ->trim(),
                        TextInput::make(CaseTerminology::PLURAL_KEY)
                            ->label('Record name, plural')
                            ->required()
                            ->maxLength(50)
                            ->trim(),
                    ])
                    ->columns(2),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    EmbeddedSchema::make('form'),
                ])
                    ->id('settings-form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save settings')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        SettingStore::setMany($this->form->getState());

        Notification::make()
            ->title('Settings saved.')
            ->success()
            ->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('users')
                ->label('Users')
                ->icon(Heroicon::OutlinedUsers)
                ->color('gray')
                ->url(UserResource::getUrl('index')),
            Action::make('plugins')
                ->label('Plugins')
                ->icon(Heroicon::OutlinedPuzzlePiece)
                ->color('gray')
                ->url(ManagePlugins::getUrl()),
        ];
    }
}
