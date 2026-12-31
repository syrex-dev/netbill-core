<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('receipt_pdf')
                ->label('Unduh Kwitansi PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->url(fn (): string => route('admin.downloads.receipt', $this->record), true),
            Action::make('proof')
                ->label('Unduh Bukti')
                ->icon(Heroicon::OutlinedPaperClip)
                ->color('gray')
                ->visible(fn (): bool => filled($this->record->proof_path))
                ->url(fn (): string => route('admin.downloads.payment-proof', $this->record), true),
        ];
    }
}
