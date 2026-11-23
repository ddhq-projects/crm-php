<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Profile extends EditProfile
{
    protected static ?string $title = 'Profile';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                Section::make('Preferences')
                    ->description('Personal settings for your account.')
                    ->schema([
                        Select::make('locale')
                            ->label('Interface language')
                            ->options([
                                'en' => 'English',
                                'ru' => 'Русский',
                            ])
                            ->placeholder('Use the system default')
                            ->helperText('Applies to the panel interface after saving.'),
                    ])
                    ->columnSpanFull(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]);
    }
}
