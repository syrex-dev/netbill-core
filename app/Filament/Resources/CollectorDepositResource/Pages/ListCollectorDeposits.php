<?php

namespace App\Filament\Resources\CollectorDepositResource\Pages;

use App\Filament\Resources\CollectorDepositResource;
use App\Filament\Resources\CollectorDepositResource\Widgets\CollectorCashSummaryWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCollectorDeposits extends ListRecords
{
    protected static string $resource = CollectorDepositResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Terima Setoran (Tanpa HP)'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CollectorCashSummaryWidget::class,
        ];
    }
}
