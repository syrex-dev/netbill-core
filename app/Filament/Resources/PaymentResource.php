<?php

namespace App\Filament\Resources;

use App\Enums\PaymentMethod;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\Billing\PaymentService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Tagihan & Pembayaran';

    protected static ?string $modelLabel = 'Pembayaran';

    protected static ?string $pluralModelLabel = 'Pembayaran & Kwitansi';

    protected static ?string $navigationLabel = 'Pembayaran';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['customer.area', 'receiver']);
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return $query->visibleTo($user);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Catat Pembayaran Baru')
                ->columns(2)
                ->description('Pembayaran otomatis dialokasikan ke tagihan tertua lebih dulu. Kelebihan masuk ke saldo pelanggan.')
                ->components([
                    Select::make('customer_id')
                        ->label('Pelanggan')
                        ->options(fn (): array => Customer::query()
                            ->visibleTo(auth()->user())
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Customer $c): array => [
                                $c->id => "{$c->code} — {$c->name}",
                            ])->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal (Rp)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->prefix('Rp')
                        ->required(),
                    Select::make('method')
                        ->label('Metode Pembayaran')
                        ->options(fn (): array => auth()->user()?->isCollectorOnly()
                            ? [PaymentMethod::Cash->value => PaymentMethod::Cash->label()]
                            : PaymentMethod::options())
                        ->default(PaymentMethod::Cash->value)
                        ->required(),
                    DateTimePicker::make('paid_at')
                        ->label('Tanggal & Jam Bayar')
                        ->default(now())
                        ->required(),
                    FileUpload::make('proof_path')
                        ->label('Bukti Pembayaran (opsional)')
                        ->disk('local')
                        ->directory('payment-proofs')
                        ->visibility('private')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                        ->maxSize(3072)
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Kwitansi')
                ->columns(3)
                ->components([
                    TextEntry::make('receipt_number')->label('No. Kwitansi')->copyable(),
                    TextEntry::make('customer.name')->label('Pelanggan'),
                    TextEntry::make('voided_at')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn ($state): string => $state ? 'Dibatalkan' : 'Aktif')
                        ->color(fn ($state): string => $state ? 'danger' : 'success'),
                    TextEntry::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                    TextEntry::make('unallocated_amount')->label('Masuk Saldo')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                    TextEntry::make('method')->label('Metode')->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                    TextEntry::make('paid_at')->label('Tanggal Bayar')->dateTime('d M Y H:i'),
                    TextEntry::make('receiver.name')->label('Diterima Oleh'),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-'),
                    TextEntry::make('void_reason')
                        ->label('Alasan Pembatalan')
                        ->visible(fn (Payment $record): bool => $record->isVoided())
                        ->columnSpanFull(),
                ]),

            Section::make('Alokasi ke Tagihan')
                ->components([
                    RepeatableEntry::make('allocations')
                        ->hiddenLabel()
                        ->columns(3)
                        ->schema([
                            TextEntry::make('invoice.number')->label('No. Tagihan'),
                            TextEntry::make('invoice.period')->label('Periode')->placeholder('-'),
                            TextEntry::make('amount')->label('Nominal Dialokasikan')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('receipt_number')
                    ->label('No. Kwitansi')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Payment $record): string => $record->customer?->area?->name ?? '-'),
                TextColumn::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->sortable(),
                TextColumn::make('unallocated_amount')
                    ->label('Ke Saldo')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (PaymentMethod $state): string => $state->label())
                    ->color(fn (PaymentMethod $state): string => $state === PaymentMethod::Cash ? 'success' : 'info'),
                TextColumn::make('receiver.name')
                    ->label('Penerima')
                    ->sortable(),
                TextColumn::make('voided_at')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Payment $record): string => $record->isVoided() ? 'Dibatalkan' : 'Aktif')
                    ->color(fn (Payment $record): string => $record->isVoided() ? 'danger' : 'success'),
            ])
            ->defaultSort('paid_at', 'desc')
            ->filters([
                SelectFilter::make('method')
                    ->label('Metode')
                    ->options(PaymentMethod::options()),
                TernaryFilter::make('voided')
                    ->label('Status Pembayaran')
                    ->trueLabel('Dibatalkan')
                    ->falseLabel('Aktif')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('voided_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('voided_at'),
                    ),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat Detail'),
                Action::make('receipt_pdf')
                    ->iconButton()
                    ->tooltip('Cetak Kwitansi PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (Payment $record): string => route('admin.downloads.receipt', $record), true),
                ActionGroup::make([
                    Action::make('void')
                        ->label('Batalkan')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->visible(fn (Payment $record): bool => auth()->user()?->can('void', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Pembatalan')
                                ->required()
                                ->maxLength(500),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Pembayaran (Void)')
                        ->modalDescription('Hanya Owner yang dapat membatalkan pembayaran. Alokasi tagihan dan saldo pelanggan akan dikembalikan secara otomatis.')
                        ->action(function (Payment $record, array $data): void {
                            try {
                                app(PaymentService::class)->voidPayment($record, $data['reason'], auth()->user());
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
                ])->tooltip('Aksi Lainnya'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }
}
