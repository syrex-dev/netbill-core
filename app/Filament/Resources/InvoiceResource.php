<?php

namespace App\Filament\Resources;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Filament\Resources\InvoiceResource\Pages;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Throwable;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Tagihan & Pembayaran';

    protected static ?string $modelLabel = 'Tagihan';

    protected static ?string $pluralModelLabel = 'Tagihan';

    protected static ?string $navigationLabel = 'Tagihan';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['customer.area', 'customer.package']);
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
            Section::make('Informasi Tagihan')
                ->columns(2)
                ->components([
                    Select::make('customer_id')
                        ->label('Pelanggan')
                        ->options(fn (): array => Customer::query()
                            ->with('package')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Customer $c): array => [
                                $c->id => "{$c->code} - {$c->name} ({$c->package?->name})",
                            ])->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set): void {
                            if (! $state) {
                                return;
                            }
                            $customer = Customer::with('package')->find($state);
                            if (! $customer) {
                                return;
                            }
                            $period = now()->format('Y-m');
                            $dueDate = app(BillingService::class)->resolveDueDate((int) $customer->due_day, $period);
                            $set('period', $period);
                            $set('due_date', $dueDate->toDateString());
                            if ($customer->package) {
                                $set('items', [
                                    [
                                        'item_type' => InvoiceItemType::Package->value,
                                        'description' => "Biaya Paket {$customer->package->name} ({$period})",
                                        'qty' => 1,
                                        'unit_price' => (int) $customer->package->price,
                                    ],
                                ]);
                            }
                        }),
                    Select::make('type')
                        ->label('Jenis Tagihan')
                        ->options(InvoiceType::options())
                        ->default(InvoiceType::Manual->value)
                        ->required(),
                    TextInput::make('period')
                        ->label('Periode (YYYY-MM)')
                        ->placeholder('2026-12')
                        ->maxLength(7)
                        ->default(now()->format('Y-m'))
                        ->helperText('Wajib diisi untuk jenis tagihan Bulanan (1 tagihan aktif per periode).'),
                    DatePicker::make('due_date')
                        ->label('Tanggal Jatuh Tempo')
                        ->default(now()->addDays(7))
                        ->required(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Rincian Item Tagihan')
                ->components([
                    Repeater::make('items')
                        ->label('Daftar Item')
                        ->schema([
                            Select::make('item_type')
                                ->label('Jenis Item')
                                ->options(InvoiceItemType::options())
                                ->default(InvoiceItemType::Package->value)
                                ->required()
                                ->columnSpan(3),
                            TextInput::make('description')
                                ->label('Keterangan')
                                ->required()
                                ->maxLength(255)
                                ->columnSpan(5),
                            TextInput::make('qty')
                                ->label('Qty')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->default(1)
                                ->required()
                                ->columnSpan(1),
                            TextInput::make('unit_price')
                                ->label('Nominal (Rp)')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->required()
                                ->columnSpan(3),
                        ])
                        ->columns(12)
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addActionLabel('Tambah Item'),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan Pembayaran')
                ->columns(['default' => 2, 'md' => 4])
                ->columnSpanFull()
                ->components([
                    TextEntry::make('total')
                        ->label('Total Tagihan')
                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                        ->size(\Filament\Support\Enums\TextSize::Large)
                        ->weight(\Filament\Support\Enums\FontWeight::Bold),
                    TextEntry::make('paid_amount')
                        ->label('Sudah Dibayar')
                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                        ->size(\Filament\Support\Enums\TextSize::Large)
                        ->weight(\Filament\Support\Enums\FontWeight::Bold)
                        ->color('success'),
                    TextEntry::make('remaining_amount')
                        ->label('Sisa Tagihan')
                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                        ->size(\Filament\Support\Enums\TextSize::Large)
                        ->weight(\Filament\Support\Enums\FontWeight::Bold)
                        ->color(fn (Invoice $record): string => $record->remaining_amount > 0 ? 'danger' : 'success'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (InvoiceStatus $state, Invoice $record): string => $record->is_overdue ? 'Menunggak' : $state->label())
                        ->color(fn (InvoiceStatus $state, Invoice $record): string => $record->is_overdue ? 'danger' : $state->color()),
                ]),

            Section::make('Informasi Tagihan')
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->components([
                    TextEntry::make('number')->label('Nomor Tagihan')->copyable()->weight(\Filament\Support\Enums\FontWeight::SemiBold),
                    TextEntry::make('customer.name')
                        ->label('Pelanggan')
                        ->url(fn (Invoice $record): ?string => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                        ->color('info'),
                    TextEntry::make('due_date')->label('Jatuh Tempo')->date('d F Y'),
                    TextEntry::make('type')->label('Jenis')->formatStateUsing(fn (InvoiceType $state): string => $state->label()),
                    TextEntry::make('period')->label('Periode')->placeholder('-'),
                    TextEntry::make('issued_at')->label('Tanggal Terbit')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                    TextEntry::make('discount_amount')->label('Diskon')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                    TextEntry::make('credit_applied_amount')
                        ->label('Potong Saldo')
                        ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                        ->placeholder('Rp 0'),
                    TextEntry::make('public_url')
                        ->label('Tautan Halaman Publik (Tanpa Login)')
                        ->url(fn (Invoice $record): string => $record->public_url, true)
                        ->copyable()
                        ->columnSpanFull(),
                    TextEntry::make('void_reason')
                        ->label('Alasan Batal')
                        ->visible(fn (Invoice $record): bool => $record->status === InvoiceStatus::Cancelled)
                        ->columnSpanFull(),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),

            Section::make('Rincian Item')
                ->columnSpanFull()
                ->components([
                    RepeatableEntry::make('items')
                        ->hiddenLabel()
                        ->columns(4)
                        ->schema([
                            TextEntry::make('item_type')->label('Jenis')->formatStateUsing(fn ($state): string => $state->label()),
                            TextEntry::make('description')->label('Keterangan'),
                            TextEntry::make('qty')->label('Qty'),
                            TextEntry::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                        ]),
                ]),

            Section::make('Riwayat Pembayaran')
                ->columnSpanFull()
                ->visible(fn (Invoice $record): bool => $record->allocations()->exists())
                ->components([
                    RepeatableEntry::make('allocations')
                        ->hiddenLabel()
                        ->columns(4)
                        ->schema([
                            TextEntry::make('payment.receipt_number')->label('No. Kwitansi')->copyable(),
                            TextEntry::make('payment.paid_at')->label('Tanggal Bayar')->dateTime('d M Y H:i'),
                            TextEntry::make('payment.method')->label('Metode')->formatStateUsing(fn ($state): string => $state?->label() ?? '-'),
                            TextEntry::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('No. Tagihan')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Invoice $record): string => $record->customer?->area?->name ?? '-'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (InvoiceType $state): string => $state->label())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('period')
                    ->label('Periode')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable()
                    ->description(fn (Invoice $record): ?string => $record->is_overdue ? 'Menunggak' : null)
                    ->toggleable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Dibayar')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('remaining_amount')
                    ->label('Sisa')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (InvoiceStatus $state, Invoice $record): string => $record->is_overdue ? 'Menunggak' : $state->label())
                    ->color(fn (InvoiceStatus $state, Invoice $record): string => $record->is_overdue ? 'danger' : $state->color())
                    ->sortable(),
            ])
            ->defaultSort('due_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(InvoiceStatus::options()),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(InvoiceType::options()),
                Filter::make('overdue')
                    ->label('Menunggak Saja')
                    ->query(fn (Builder $query): Builder => $query->overdue()),
            ])
            ->recordActions([
                Action::make('record_payment')
                    ->label('Bayar')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->button()
                    ->size('xs')
                    ->authorize(fn (Invoice $record): bool => Gate::allows('view', $record)
                        && (Gate::allows('payments.record') || Gate::allows('payments.record_cash')))
                    ->visible(fn (Invoice $record): bool => in_array($record->status, [InvoiceStatus::Unpaid, InvoiceStatus::Partial], true)
                        && (Gate::allows('payments.record') || Gate::allows('payments.record_cash')))
                    ->form([
                        TextInput::make('amount')
                            ->label('Nominal Pembayaran (Rp)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->prefix('Rp')
                            ->default(fn (Invoice $record): int => $record->remaining_amount)
                            ->required(),
                        Select::make('method')
                            ->label('Metode')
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
                            ->label('Tanggal Bayar')
                            ->default(now())
                            ->required(),
                        FileUpload::make('proof_path')
                            ->label('Bukti Transfer (opsional)')
                            ->disk('local')
                            ->directory('payment-proofs')
                            ->visibility('private')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                            ->maxSize(3072),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Invoice $record, array $data, $livewire): void {
                        abort_unless(Gate::allows('view', $record)
                            && (Gate::allows('payments.record') || Gate::allows('payments.record_cash')), 403);
                        try {
                            /** @var User|null $receiver */
                            $receiver = Auth::user();
                            $payment = app(PaymentService::class)->recordPayment(
                                customer: $record->customer,
                                amount: (int) $data['amount'],
                                method: PaymentMethod::from($data['method']),
                                receiver: $receiver,
                                paidAt: $data['paid_at'] ? \Carbon\CarbonImmutable::parse($data['paid_at']) : now(),
                                proofPath: $data['proof_path'] ?? null,
                                notes: $data['notes'] ?? null,
                            );

                            Notification::make()
                                ->title("Pembayaran tercatat ({$payment->receipt_number})")
                                ->body($payment->unallocated_amount > 0
                                    ? 'Kelebihan '.Money::formatRupiah($payment->unallocated_amount).' dicatat sebagai kelebihan bayar.'
                                    : 'Alokasi tagihan telah diperbarui.')
                                ->success()
                                ->send();
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Gagal mencatat pembayaran')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                ViewAction::make()->iconButton()->tooltip('Lihat Detail'),
                ActionGroup::make([
                    Action::make('open_public_link')
                        ->label('Buka Link Tagihan')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (Invoice $record): string => $record->public_url, shouldOpenInNewTab: true),
                    Action::make('send_wa')
                        ->label('Kirim WA')
                        ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->color('info')
                        ->authorize(fn (Invoice $record): bool => Gate::allows('view', $record)
                            && (Gate::allows('whatsapp.send') || Gate::allows('whatsapp.send_invoice')))
                        ->visible(fn (Invoice $record): bool => in_array($record->status, [InvoiceStatus::Unpaid, InvoiceStatus::Partial], true)
                            && (Gate::allows('whatsapp.send') || Gate::allows('whatsapp.send_invoice')))
                        ->action(function (Invoice $record): void {
                            abort_unless(Gate::allows('view', $record)
                                && (Gate::allows('whatsapp.send') || Gate::allows('whatsapp.send_invoice')), 403);
                            $template = \App\Models\MessageTemplate::query()
                                ->where('type', \App\Enums\MessageType::InvoiceCreated->value)
                                ->first();
                            $bodyTemplate = $template?->body ?? 'Halo {nama}, tagihan periode {periode} sebesar {total} jatuh tempo {jatuh_tempo}. Detail: {link_tagihan}';
                            $service = app(\App\Services\WhatsApp\WhatsAppMessageService::class);
                            $rendered = $service->renderTemplate($bodyTemplate, $record->customer, $record);

                            $service->enqueue(
                                customer: $record->customer,
                                type: \App\Enums\MessageType::InvoiceCreated,
                                body: $rendered,
                                invoice: $record,
                                template: $template,
                                createdBy: Auth::id(),
                            );

                            Notification::make()
                                ->title('Pesan tagihan ditambahkan ke antrean WhatsApp')
                                ->success()
                                ->send();
                        }),
                    Action::make('cancel')
                        ->label('Batal')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->authorize(fn (Invoice $record): bool => Gate::allows('cancel', $record))
                        ->visible(fn (Invoice $record): bool => $record->status !== InvoiceStatus::Cancelled
                            && $record->paid_amount === 0
                            && Gate::allows('cancel', $record))
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Pembatalan')
                                ->required()
                                ->maxLength(500),
                        ])
                        ->requiresConfirmation()
                        ->action(function (Invoice $record, array $data, $livewire): void {
                            abort_unless(Gate::allows('view', $record)
                                && (Gate::allows('payments.record') || Gate::allows('payments.record_cash')), 403);
                            try {
                                app(BillingService::class)->cancelInvoice($record, $data['reason'], Auth::id());
                                Notification::make()
                                    ->title('Tagihan dibatalkan')
                                    ->success()
                                    ->send();
                                $livewire->redirect(static::getUrl('index'), navigate: true);
                            } catch (Throwable $e) {
                                Notification::make()
                                    ->title('Gagal membatalkan tagihan')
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
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
        ];
    }
}
