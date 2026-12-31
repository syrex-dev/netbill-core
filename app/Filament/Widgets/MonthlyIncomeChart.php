<?php

namespace App\Filament\Widgets;

use App\Services\Reports\ReportService;
use Filament\Widgets\ChartWidget;

class MonthlyIncomeChart extends ChartWidget
{
    protected ?string $heading = 'Grafik Pemasukan 12 Bulan Terakhir';

    protected ?string $maxHeight = '260px';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('reports.finance') ?? false;
    }

    protected function getData(): array
    {
        $data = app(ReportService::class)->incomeLast12Months();

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan (Rp)',
                    'data' => $data['values'],
                    'backgroundColor' => 'rgba(2, 132, 199, 0.72)',
                    'borderColor' => '#0284c7',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
