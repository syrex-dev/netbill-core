<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\PaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Throwable;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Payment $record */
        $record = $this->record;

        return [
            Action::make('view_customer')
                ->label('Lihat Pelanggan')
                ->icon(Heroicon::OutlinedUser)
                ->color('gray')
                ->visible(fn (): bool => $record->customer_id !== null)
                ->url(fn (): string => CustomerResource::getUrl('view', ['record' => $record->customer_id])),
            Action::make('proof')
                ->label('Unduh Bukti')
                ->icon(Heroicon::OutlinedPaperClip)
                ->color('gray')
                ->visible(fn (): bool => filled($record->proof_path))
                ->url(fn (): string => route('admin.downloads.payment-proof', $record), true),
            Action::make('receipt_pdf')
                ->label('Unduh Kwitansi PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->url(fn (): string => route('admin.downloads.receipt', $record), true),
            Action::make('void')
                ->label('Batalkan')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->outlined()
                ->visible(fn (): bool => Gate::allows('void', $record))
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan Pembatalan')
                        ->required()
                        ->maxLength(500),
                ])
                ->requiresConfirmation()
                ->modalHeading('Batalkan Pembayaran (Void)')
                ->modalDescription('Hanya Owner yang dapat membatalkan pembayaran. Alokasi tagihan dan kelebihan bayar akan dikembalikan secara otomatis.')
                ->action(function (array $data) use ($record): void {
                    /** @var User|null $user */
                    $user = Auth::user();
                    try {
                        app(PaymentService::class)->voidPayment($record, $data['reason'], $user);
                        $this->record->refresh();
                        Notification::make()
                            ->title("Pembayaran {$record->receipt_number} dibatalkan")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gagal membatalkan pembayaran')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
