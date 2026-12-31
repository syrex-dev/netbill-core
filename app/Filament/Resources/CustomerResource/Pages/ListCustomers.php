<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Pages\ExportData;
use App\Filament\Pages\ImportCustomers;
use App\Filament\Resources\CustomerResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Impor')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(ImportCustomers::getUrl())
                ->visible(fn (): bool => ImportCustomers::canAccess()),
            Action::make('export')
                ->label('Ekspor Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(ExportData::getUrl())
                ->visible(fn (): bool => ExportData::canAccess()),
            CreateAction::make()->label('Tambah Pelanggan'),
        ];
    }
}
