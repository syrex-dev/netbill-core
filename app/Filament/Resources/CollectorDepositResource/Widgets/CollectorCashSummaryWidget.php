<?php

namespace App\Filament\Resources\CollectorDepositResource\Widgets;

use App\Services\Billing\CollectorDepositService;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class CollectorCashSummaryWidget extends Widget
{
    protected string $view = 'filament.widgets.collector-cash-summary';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    #[On('collector-deposit-updated')]
    public function refreshSummary(): void
    {
        // Trigger re-render widget saat setoran diterima/ditolak
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'rows' => app(CollectorDepositService::class)->allCollectorsSummary(),
        ];
    }
}
