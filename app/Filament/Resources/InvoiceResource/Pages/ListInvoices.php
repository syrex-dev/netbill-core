<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Filament\Resources\InvoiceResource;
use App\Services\Billing\BillingService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_monthly')
                ->label('Terbitkan Tagihan Otomatis')
                ->icon(Heroicon::OutlinedBolt)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Terbitkan Tagihan Bulanan Otomatis')
                ->modalDescription('Sistem akan membuat tagihan bulanan untuk pelanggan aktif/isolir yang jatuh temponya berada dalam 7 hari ke depan tanpa duplikat.')
                ->visible(fn (): bool => auth()->user()?->can('invoices.manage') ?? false)
                ->action(function (): void {
                    $result = app(BillingService::class)->generateMonthlyInvoices();

                    Notification::make()
                        ->title('Penerbitan tagihan selesai')
                        ->body("{$result['created']} tagihan dibuat, {$result['skipped']} dilewati ({$result['period_window']}).")
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Buat Tagihan Manual'),
        ];
    }
}
