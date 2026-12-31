<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\Billing\BillingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var Invoice $record */
        $record = $this->record;

        return "Tagihan {$record->number}";
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Invoice $record */
        $record = $this->record;

        return implode(' · ', array_filter([
            $record->customer?->name,
            $record->period ? "Periode {$record->period}" : null,
            $record->is_overdue ? 'Menunggak' : $record->status->label(),
        ]));
    }

    protected function getHeaderActions(): array
    {
        /** @var Invoice $record */
        $record = $this->record;

        return [
            Action::make('open_customer')
                ->label('Lihat Pelanggan')
                ->icon(Heroicon::OutlinedUser)
                ->color('gray')
                ->url(fn (): string => CustomerResource::getUrl('view', ['record' => $record->customer_id]))
                ->visible(fn (): bool => $record->customer_id !== null),

            Action::make('open_public')
                ->label('Halaman Publik')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => $record->public_url, true),

            Action::make('download_pdf')
                ->label('Unduh PDF Resmi')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('info')
                ->url(fn (): string => route('public.invoice.pdf', $record->public_token)),

            Action::make('cancel_invoice')
                ->label('Batalkan Tagihan')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $record->status !== InvoiceStatus::Cancelled
                    && (int) $record->paid_amount === 0
                    && (auth()->user()?->can('invoices.manage') ?? false))
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan Pembatalan')
                        ->required()
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    abort_unless(auth()->user()?->can('invoices.manage') ?? false, 403);
                    try {
                        app(BillingService::class)->cancelInvoice($record, (string) $data['reason'], auth()->id());
                        $this->record->refresh();
                        Notification::make()
                            ->title("Tagihan {$record->number} dibatalkan")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gagal membatalkan tagihan')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
