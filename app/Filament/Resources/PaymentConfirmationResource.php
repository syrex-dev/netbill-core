<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\PaymentConfirmationResource\Pages;
use App\Models\PaymentConfirmation;
use App\Models\User;
use App\Services\Portal\PaymentConfirmationService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Throwable;
use UnitEnum;

class PaymentConfirmationResource extends Resource
{
    protected static ?string $model = PaymentConfirmation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Tagihan & Pembayaran';

    protected static ?string $modelLabel = 'Konfirmasi Transfer';

    protected static ?string $pluralModelLabel = 'Konfirmasi Transfer Manual';

    protected static ?string $navigationLabel = 'Konfirmasi Transfer';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = PaymentConfirmation::query()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('invoice.number')->label('Tagihan')->placeholder('Otomatis (tertua)'),
                TextColumn::make('bank_name')->label('Bank')->searchable(),
                TextColumn::make('sender_name')->label('Pengirim')->searchable(),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::formatRupiah($state))->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('payment.receipt_number')->label('Kwitansi')->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu Verifikasi',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->iconButton()
                    ->tooltip('Lihat Bukti Transfer')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->url(fn (PaymentConfirmation $record): string => route('admin.downloads.payment-confirmation-proof', $record))
                    ->openUrlInNewTab(),
                Action::make('approve')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->authorize(fn (): bool => static::canViewAny())
                    ->visible(fn (PaymentConfirmation $record): bool => $record->status === 'pending')
                    ->action(function (PaymentConfirmation $record, $livewire): void {
                        abort_unless(static::canViewAny(), 403);
                        try {
                            /** @var User|null $user */
                            $user = Auth::user();
                            $payment = app(PaymentConfirmationService::class)->approve($record, $user);
                            Notification::make()
                                ->title("Transfer disetujui - Kwitansi {$payment->receipt_number}")
                                ->body('Pembayaran dicatat, tagihan dialokasikan, dan buka isolir diantrekan bila perlu.')
                                ->success()
                                ->send();
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        } catch (Throwable $e) {
                            Notification::make()->title('Gagal menyetujui')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize(fn (): bool => static::canViewAny())
                    ->visible(fn (PaymentConfirmation $record): bool => $record->status === 'pending')
                    ->form([
                        Textarea::make('rejection_reason')->label('Alasan Penolakan')->required()->maxLength(500),
                    ])
                    ->action(function (PaymentConfirmation $record, array $data, $livewire): void {
                        abort_unless(static::canViewAny(), 403);
                        try {
                            /** @var User|null $user */
                            $user = Auth::user();
                            app(PaymentConfirmationService::class)->reject($record, $user, (string) $data['rejection_reason']);
                            Notification::make()->title('Konfirmasi transfer ditolak')->warning()->send();
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        } catch (Throwable $e) {
                            Notification::make()->title('Gagal menolak')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentConfirmations::route('/'),
        ];
    }
}
