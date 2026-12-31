<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\PaymentMethod;
use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Riwayat Pembayaran';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user && ($user->can('payments.record') || $user->can('payments.record_cash'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('receipt_number')
            ->columns([
                TextColumn::make('receipt_number')->label('No. Kwitansi')->searchable(),
                TextColumn::make('paid_at')->label('Tanggal Bayar')->dateTime('d M Y H:i'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                TextColumn::make('unallocated_amount')->label('Ke Saldo')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                TextColumn::make('method')->label('Metode')->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                TextColumn::make('voided_at')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Payment $record): string => $record->isVoided() ? 'Dibatalkan' : 'Aktif')
                    ->color(fn (Payment $record): string => $record->isVoided() ? 'danger' : 'success'),
            ])
            ->defaultSort('paid_at', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record])),
                Action::make('receipt_pdf')
                    ->label('Kwitansi')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (Payment $record): string => route('admin.downloads.receipt', $record), true),
            ]);
    }
}
