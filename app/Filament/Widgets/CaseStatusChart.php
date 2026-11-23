<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\CaseStatus;
use App\Models\CrmCase;
use App\Support\CaseTerminology;
use Filament\Widgets\ChartWidget;

class CaseStatusChart extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public function getHeading(): string
    {
        return CaseTerminology::plural().' by status';
    }

    public function getDescription(): string
    {
        return 'Distribution across the five statuses';
    }

    public static function canView(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = CrmCase::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = [];
        $data = [];

        foreach (CaseStatus::cases() as $status) {
            $labels[] = $status->getLabel();
            $data[] = (int) ($counts[$status->value] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => CaseTerminology::plural(),
                    'data' => $data,
                    'backgroundColor' => ['#0ea5e9', '#f59e0b', '#64748b', '#22c55e', '#ef4444'],
                ],
            ],
            'labels' => $labels,
        ];
    }
}
