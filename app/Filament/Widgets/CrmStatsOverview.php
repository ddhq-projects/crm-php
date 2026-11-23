<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use App\Support\CaseTerminology;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CrmStatsOverview extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Customers', (string) Customer::query()->count())
                ->description('All customer records'),
            Stat::make('Active users', (string) User::query()->where('active', true)->count())
                ->description('Users who can receive work items'),
            Stat::make(CaseTerminology::plural(), (string) CrmCase::query()->count())
                ->description('Every record in the pipeline'),
            Stat::make('Open '.CaseTerminology::lowerPlural(), (string) CrmCase::query()->open()->count())
                ->description('Not resolved or closed'),
            Stat::make('Unassigned', (string) CrmCase::query()->unassigned()->count())
                ->description('Open records without an owner'),
        ];
    }
}
