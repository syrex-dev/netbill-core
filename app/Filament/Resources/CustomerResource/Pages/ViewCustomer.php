<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Filament\Pages\RouterMonitoringPage;
use App\Filament\Resources\CustomerResource;
use App\Jobs\SyncCustomerToRouterJob;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Billing\PaymentService;
use App\Services\MikroTik\IsolationService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var Customer $record */
        $record = $this->record;

        return $record->name;
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Customer $record */
        $record = $this->record;

        return implode(' · ', array_filter([
            $record->code,
            $record->package?->name,
            'Status: '.$record->status->label(),
            $record->is_online ? 'Online' : 'Offline',
        ]));
    }

    protected function getHeaderActions(): array
    {
        /** @var Customer $record */
        $record = $this->record;

        return [
            Action::make('whatsapp')
                ->label('Chat WA')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->url(fn (): string => 'https://wa.me/'.$record->phone, shouldOpenInNewTab: true)
                ->visible(fn (): bool => filled($record->phone)),

            Action::make('record_payment')
                ->label('Catat Bayar')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('payments.record') || auth()->user()?->can('payments.record_cash'))
                ->form([
                    TextInput::make('amount')
                        ->label('Nominal Pembayaran (Rp)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->prefix('Rp')
                        ->default(fn (): int => max(0, (int) $record->invoices()
                            ->whereIn('status', ['unpaid', 'partial'])
                            ->get()
                            ->sum(fn ($i) => $i->remaining_amount)) ?: (int) ($record->package?->price ?? 0))
                        ->required(),
                    Select::make('method')
                        ->label('Metode')
                        ->options(fn (): array => auth()->user()?->isCollectorOnly()
                            ? [PaymentMethod::Cash->value => PaymentMethod::Cash->label()]
                            : PaymentMethod::options())
                        ->default(PaymentMethod::Cash->value)
                        ->required(),
                    DateTimePicker::make('paid_at')
                        ->label('Tanggal Bayar')
                        ->default(now())
                        ->required(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    abort_unless(auth()->user()?->can('payments.record') || auth()->user()?->can('payments.record_cash'), 403);
                    try {
                        $payment = app(PaymentService::class)->recordPayment(
                            customer: $record,
                            amount: (int) $data['amount'],
                            method: PaymentMethod::from($data['method']),
                            receiver: auth()->user(),
                            paidAt: $data['paid_at'] ? CarbonImmutable::parse($data['paid_at']) : now(),
                            notes: $data['notes'] ?? null,
                        );
                        $this->record->refresh();
                        Notification::make()
                            ->title("Pembayaran tercatat ({$payment->receipt_number})")
                            ->body($payment->unallocated_amount > 0
                                ? 'Kelebihan '.Money::formatRupiah($payment->unallocated_amount).' masuk ke saldo pelanggan.'
                                : 'Alokasi tagihan telah diperbarui.')
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gagal mencatat pembayaran')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            EditAction::make()
                ->label('Ubah')
                ->color('gray'),

            ActionGroup::make([
                Action::make('create_ticket')
                    ->label('Buat Tiket Gangguan')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->visible(fn (): bool => auth()->user()?->can('tickets.manage') ?? false)
                    ->form([
                        Select::make('category')
                            ->label('Kategori')
                            ->options([
                                'Koneksi Putus / LOS' => 'Koneksi Putus / LOS',
                                'Internet Lambat' => 'Internet Lambat',
                                'Router / Modem Bermasalah' => 'Router / Modem Bermasalah',
                                'Relokasi / Kabel' => 'Relokasi / Kabel',
                                'Lainnya' => 'Lainnya',
                            ])
                            ->default('Koneksi Putus / LOS')
                            ->required(),
                        Select::make('priority')
                            ->label('Prioritas')
                            ->options(TicketPriority::options())
                            ->default(TicketPriority::Medium->value)
                            ->required(),
                        Select::make('technician_id')
                            ->label('Teknisi (Opsional)')
                            ->options(fn (): array => User::role(UserRole::Technician->value)->pluck('name', 'id')->all()),
                        Textarea::make('description')
                            ->label('Deskripsi Gangguan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (array $data) use ($record): void {
                        abort_unless(auth()->user()?->can('tickets.manage') ?? false, 403);
                        $ticket = Ticket::query()->create([
                            'customer_id' => $record->id,
                            'category' => $data['category'],
                            'priority' => TicketPriority::from($data['priority']),
                            'status' => TicketStatus::Open,
                            'technician_id' => $data['technician_id'] ?? null,
                            'description' => trim((string) $data['description']),
                            'created_by' => auth()->id(),
                        ]);
                        Notification::make()
                            ->title("Tiket {$ticket->code} berhasil dibuat")
                            ->success()
                            ->send();
                    }),

                Action::make('isolate')
                    ->label('Isolir Pelanggan')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->authorize(fn (): bool => auth()->user()?->can('update', $record) ?? false)
                    ->visible(fn (): bool => $record->status === CustomerStatus::Active
                        && ! $record->isolation_exempt
                        && (auth()->user()?->can('customers.update') ?? false))
                    ->action(function () use ($record): void {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $res = app(IsolationService::class)->isolateCustomer($record, auth()->user());
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? "Pelanggan {$record->name} diisolir" : 'Gagal isolir')
                            ->body($res['message'])
                            ->{$res['success'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Action::make('unisolate')
                    ->label('Buka Isolir')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->authorize(fn (): bool => auth()->user()?->can('update', $record) ?? false)
                    ->visible(fn (): bool => $record->status === CustomerStatus::Isolated
                        && (auth()->user()?->can('customers.update') ?? false))
                    ->action(function () use ($record): void {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $res = app(IsolationService::class)->unisolateCustomer($record, auth()->user());
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? "Isolir {$record->name} dibuka" : 'Gagal buka isolir')
                            ->body($res['message'])
                            ->{$res['success'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Action::make('sync_router')
                    ->label('Sinkron ke Router')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('info')
                    ->visible(fn (): bool => filled($record->pppoe_username) && (auth()->user()?->can('routers.manage') ?? false))
                    ->form([
                        Select::make('sync_action')
                            ->label('Aksi ke Router MikroTik')
                            ->options([
                                'create' => 'Buat PPPoE Secret Baru',
                                'update_profile' => 'Samakan Profil PPPoE',
                                'disable' => 'Nonaktifkan Secret (Jangan Hapus)',
                                'enable' => 'Aktifkan Kembali Secret',
                            ])
                            ->default($record->status === CustomerStatus::Stopped ? 'disable' : 'update_profile')
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->action(function (array $data) use ($record): void {
                        abort_unless(auth()->user()?->can('routers.manage') ?? false, 403);
                        SyncCustomerToRouterJob::dispatch($record->id, $data['sync_action'], auth()->id());
                        Notification::make()
                            ->title('Perintah sinkronisasi router diantrekan')
                            ->success()
                            ->send();
                    }),

                Action::make('open_maps')
                    ->label('Buka di Google Maps')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->url(fn (): string => "https://maps.google.com/?q={$record->latitude},{$record->longitude}", shouldOpenInNewTab: true)
                    ->visible(fn (): bool => $record->latitude !== null && $record->longitude !== null),

                Action::make('open_monitoring')
                    ->label('Monitoring Router')
                    ->icon(Heroicon::OutlinedChartBarSquare)
                    ->url(fn (): string => RouterMonitoringPage::getUrl($record->router_id ? ['router' => $record->router_id] : []))
                    ->visible(fn (): bool => auth()->user()?->can('routers.manage') ?? false),
            ])
                ->label('Aksi')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray'),
        ];
    }
}
