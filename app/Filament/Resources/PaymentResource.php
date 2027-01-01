<?php

namespace App\Filament\Resources;

use App\Enums\PaymentMethod;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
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
        $query = parent::getEloquentQuery()->with(['customer.area', 'receiver', 'allocations.invoice']);
        /** @var User|null $user */
        $user = Auth::user();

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
                ->description('Pembayaran otomatis dialokasikan ke tagihan tertua lebih dulu. Kelebihan bayar otomatis memotong tagihan berikutnya.')
                ->components([
                    Select::make('customer_id')
                        ->label('Pelanggan')
                        ->options(fn (): array => Customer::query()
                            ->visibleTo(Auth::user())
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Customer $c): array => [
                                $c->id => "{$c->code} - {$c->name}",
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
                        ->options(function (): array {
                            /** @var User|null $user */
                            $user = Auth::user();

                            return $user?->isCollectorOnly()
                                ? [PaymentMethod::Cash->value => PaymentMethod::Cash->label()]
                                : PaymentMethod::options();
                        })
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
            Section::make()
                ->columnSpanFull()
                ->columns(['default' => 2, 'lg' => 4])
                ->schema([
                    TextEntry::make('amount')
                        ->label('Nominal Dibayar')
                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color(fn (Payment $record): string => $record->isVoided() ? 'gray' : 'success'),

                    TextEntry::make('allocated_summary')
                        ->label('Dialokasikan ke Tagihan')
                        ->state(fn (Payment $record): string => Money::formatRupiah((int) $record->allocations->sum('amount')))
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold),

                    TextEntry::make('unallocated_amount')
                        ->label(new HtmlString(
                            '<span style="display:inline-flex;align-items:center;gap:0.35rem;">'
                            .'<span>Kelebihan Bayar</span>'
                            .'<span x-data x-tooltip.raw="Otomatis memotong tagihan berikutnya jika ada pembayaran berlebih." aria-label="Otomatis memotong tagihan berikutnya jika ada pembayaran berlebih." style="display:inline-flex;align-items:center;color:var(--tc-text-soft,#64748b);cursor:help;">'
                            .'<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:0.95rem;height:0.95rem;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>'
                            .'</span>'
                            .'</span>'
                        ))
                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color(fn ($state): string => (int) $state > 0 ? 'info' : 'gray'),

                    TextEntry::make('status_badge')
                        ->label('Status Kwitansi')
                        ->state(fn (Payment $record): string => $record->isVoided() ? 'Dibatalkan' : 'Sah / Aktif')
                        ->badge()
                        ->color(fn (Payment $record): string => $record->isVoided() ? 'danger' : 'success'),
                ]),

            Grid::make(['default' => 1, 'lg' => 2])
                ->columnSpanFull()
                ->schema([
                    Section::make('Informasi Kwitansi')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('receipt_number')
                                ->label('No. Kwitansi')
                                ->weight(FontWeight::SemiBold)
                                ->copyable(),

                            TextEntry::make('customer.name')
                                ->label('Pelanggan')
                                ->weight(FontWeight::SemiBold)
                                ->url(fn (Payment $record): ?string => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                                ->color('primary'),

                            TextEntry::make('method')
                                ->label('Metode Pembayaran')
                                ->badge()
                                ->formatStateUsing(fn (PaymentMethod $state): string => $state->label())
                                ->color(fn (PaymentMethod $state): string => $state === PaymentMethod::Cash ? 'success' : 'info'),

                            TextEntry::make('paid_at')
                                ->label('Tanggal Bayar')
                                ->dateTime('d M Y H:i'),

                            TextEntry::make('receiver.name')
                                ->label('Diterima Oleh')
                                ->placeholder('-'),

                            TextEntry::make('customer.area.name')
                                ->label('Wilayah')
                                ->placeholder('-'),

                            TextEntry::make('proof_path')
                                ->label('Bukti Pembayaran')
                                ->state(fn (Payment $record): string => filled($record->proof_path) ? 'Lihat / Unduh Bukti' : 'Tidak ada lampiran')
                                ->url(fn (Payment $record): ?string => filled($record->proof_path) ? route('admin.downloads.payment-proof', $record) : null, shouldOpenInNewTab: true)
                                ->color(fn (Payment $record): string => filled($record->proof_path) ? 'primary' : 'gray')
                                ->columnSpanFull(),

                            TextEntry::make('notes')
                                ->label('Catatan')
                                ->placeholder('-')
                                ->columnSpanFull(),

                            TextEntry::make('voided_at')
                                ->label('Dibatalkan Pada')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (Payment $record): bool => $record->isVoided()),

                            TextEntry::make('void_reason')
                                ->label('Alasan Pembatalan')
                                ->visible(fn (Payment $record): bool => $record->isVoided())
                                ->color('danger')
                                ->columnSpanFull(),
                        ]),

                    Section::make('Alokasi ke Tagihan')
                        ->description('Rincian tagihan yang lunas atau berkurang dari pembayaran ini.')
                        ->schema([
                            RepeatableEntry::make('allocations')
                                ->hiddenLabel()
                                ->columns(3)
                                ->placeholder('Seluruh nominal dicatat sebagai kelebihan bayar.')
                                ->schema([
                                    TextEntry::make('invoice.number')
                                        ->label('No. Tagihan')
                                        ->weight(FontWeight::SemiBold)
                                        ->url(fn (PaymentAllocation $record): ?string => $record->invoice_id ? InvoiceResource::getUrl('view', ['record' => $record->invoice_id]) : null)
                                        ->color('primary'),

                                    TextEntry::make('invoice.period')
                                        ->label('Periode')
                                        ->placeholder('-'),

                                    TextEntry::make('amount')
                                        ->label('Dialokasikan')
                                        ->weight(FontWeight::SemiBold)
                                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                                ]),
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
                    ->label('Kelebihan Bayar')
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
                        ->visible(fn (Payment $record): bool => Gate::allows('void', $record))
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Pembatalan')
                                ->required()
                                ->maxLength(500),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Pembayaran (Void)')
                        ->modalDescription('Hanya Owner yang dapat membatalkan pembayaran. Alokasi tagihan dan kelebihan bayar akan dikembalikan secara otomatis.')
                        ->action(function (Payment $record, array $data, $livewire): void {
                            /** @var User|null $user */
                            $user = Auth::user();
                            try {
                                app(PaymentService::class)->voidPayment($record, $data['reason'], $user);
                                Notification::make()
                                    ->title("Pembayaran {$record->receipt_number} dibatalkan")
                                    ->success()
                                    ->send();
                                $livewire->redirect(static::getUrl('index'), navigate: true);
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
