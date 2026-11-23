<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Customer')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('company')
                            ->maxLength(150)
                            ->default(''),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->maxLength(150)
                            ->default(''),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(50)
                            ->default(''),
                        Textarea::make('notes')
                            ->rows(4)
                            ->default('')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
