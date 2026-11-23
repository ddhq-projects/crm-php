<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\Schemas;

use App\Models\Customer;
use App\Support\CaseTerminology;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Contact')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(150),
                        Select::make('customer_id')
                            ->label('Customer')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('No customer')
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && ! Customer::query()->whereKey($value)->exists()) {
                                    $fail('The selected customer does not exist.');
                                }
                            }),
                        TextInput::make('job_title')
                            ->label('Job title')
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
                Section::make(CaseTerminology::plural())
                    ->schema([
                        Select::make('cases')
                            ->label('Linked '.CaseTerminology::lowerPlural())
                            ->relationship('cases', 'title')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
