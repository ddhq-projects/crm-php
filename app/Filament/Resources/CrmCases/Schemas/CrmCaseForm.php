<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases\Schemas;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Enums\CaseType;
use App\Enums\UserRole;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use App\Support\CaseTerminology;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CrmCaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make(CaseTerminology::singular())
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        Select::make('kind')
                            ->label('Type')
                            ->options(CaseType::class)
                            ->default(CaseType::Lead->value)
                            ->required(),
                        Select::make('status')
                            ->options(CaseStatus::class)
                            ->default(CaseStatus::New->value)
                            ->required(),
                        Select::make('priority')
                            ->options(CasePriority::class)
                            ->default(CasePriority::Normal->value)
                            ->required(),
                        TextInput::make('amount')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->prefix('$')
                            ->required(),
                    ])
                    ->columnSpanFull(),
                Section::make('Relationships')
                    ->schema([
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
                        Select::make('assignee_id')
                            ->label('Assignee')
                            ->relationship(
                                'assignee',
                                'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('active', true)
                                    ->whereIn('role', [UserRole::Admin->value, UserRole::User->value]),
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('Unassigned')
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (blank($value)) {
                                    return;
                                }

                                $assignable = User::query()
                                    ->whereKey($value)
                                    ->where('active', true)
                                    ->whereIn('role', [UserRole::Admin->value, UserRole::User->value])
                                    ->exists();

                                if (! $assignable) {
                                    $fail('Choose an active administrator or user.');
                                }
                            }),
                        Select::make('contacts')
                            ->label('Linked contacts')
                            ->relationship('contacts', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull()
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                $ids = collect(is_array($value) ? $value : [])
                                    ->filter()
                                    ->map(fn (mixed $id): int => (int) $id)
                                    ->unique();

                                if ($ids->isEmpty()) {
                                    return;
                                }

                                if (Contact::query()->whereIn('id', $ids)->count() !== $ids->count()) {
                                    $fail('One of the selected contacts does not exist.');
                                }
                            }),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Details')
                    ->schema([
                        DatePicker::make('due_date')
                            ->native(false)
                            ->nullable(),
                        Textarea::make('description')
                            ->rows(5)
                            ->default('')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
