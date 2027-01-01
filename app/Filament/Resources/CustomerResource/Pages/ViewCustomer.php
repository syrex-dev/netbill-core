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
use Illuminate\Support\Facades\Auth;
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
                ->visible(fn (): bool => Auth::user()?->can('payments.record') || Auth::user()?->can('payments.record_cash'))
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
                        ->options(fn (): array => Auth::user()?->isCollectorOnly()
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
                    abort_unless(Auth::user()?->can('payments.record') || Auth::user()?->can('payments.record_cash'), 403);
                    try {
                        $payment = app(PaymentService::class)->recordPayment(
                            customer: $record,
                            amount: (int) $data['amount'],
                            method: PaymentMethod::from($data['method']),
                            receiver: Auth::user(),
                            paidAt: $data['paid_at'] ? CarbonImmutable::parse($data['paid_at']) : now(),
                            notes: $data['notes'] ?? null,
                        );
                        $this->record->refresh();
                        Notification::make()
                            ->title("Pembayaran tercatat ({$payment->receipt_number})")
                            ->body($payment->unallocated_amount > 0
                                ? 'Kelebihan '.Money::formatRupiah($payment->unallocated_amount).' dicatat sebagai kelebihan bayar (otomatis memotong tagihan berikutnya).'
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
                    ->visible(fn (): bool => Auth::user()?->can('tickets.manage') ?? false)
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
                        abort_unless(Auth::user()?->can('tickets.manage') ?? false, 403);
                        $ticket = Ticket::query()->create([
                            'customer_id' => $record->id,
                            'category' => $data['category'],
                            'priority' => TicketPriority::from($data['priority']),
                            'status' => TicketStatus::Open,
                            'technician_id' => $data['technician_id'] ?? null,
                            'description' => trim((string) $data['description']),
                            'created_by' => Auth::id(),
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
                    ->modalHeading(fn (): string => "Konfirmasi Isolir: {$record->name}")
                    ->modalDescription(function () use ($record): string {
                        $info = app(IsolationService::class)->inspectSecretForConfirmation($record);
                        $lines = ["Pelanggan: {$record->name} ({$record->code})"];
                        if ($info['has_secret']) {
                            $lines[] = "Secret PPPoE: {$info['pppoe_username']} (Router: {$info['router_name']})";
                            if ($info['profile']) {
                                $lines[] = "Profil saat ini (akan disimpan): {$info['profile']}";
                            }
                            if (! $info['is_managed']) {
                                $lines[] = 'PERHATIAN: Secret ini TIDAK memiliki penanda TantriCell (buatan Winbox). Pastikan secret ini memang milik pelanggan tersebut sebelum melanjutkan.';
                            }
                            if ($info['read_only'] && ! $info['simulated']) {
                                $lines[] = 'Router sedang mode BACA SAJA - perintah akan ditolak dan status pelanggan tidak berubah.';
                            }
                        } else {
                            $lines[] = 'Pelanggan belum memiliki secret PPPoE terhubung (isolir hanya dicatat di web).';
                        }

                        return implode("\n", $lines);
                    })
                    ->authorize(fn (): bool => Auth::user()?->can('update', $record) ?? false)
                    ->visible(fn (): bool => $record->status === CustomerStatus::Active
                        && ! $record->isolation_exempt
                        && (Auth::user()?->can('customers.update') ?? false))
                    ->action(function () use ($record): void {
                        abort_unless(Auth::user()?->can('update', $record) ?? false, 403);
                        $res = app(IsolationService::class)->isolateCustomer($record, Auth::user());
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? (! empty($res['simulated']) ? "Simulasi isolir {$record->name}" : "Pelanggan {$record->name} diisolir") : 'Gagal isolir')
                            ->body($res['message'])
                            ->{$res['success'] ? (! empty($res['simulated']) ? 'info' : 'success') : 'danger'}()
                            ->send();
                    }),

                Action::make('unisolate')
                    ->label('Buka Isolir')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->authorize(fn (): bool => Auth::user()?->can('update', $record) ?? false)
                    ->visible(fn (): bool => $record->status === CustomerStatus::Isolated
                        && (Auth::user()?->can('customers.update') ?? false))
                    ->action(function () use ($record): void {
                        abort_unless(Auth::user()?->can('update', $record) ?? false, 403);
                        $res = app(IsolationService::class)->unisolateCustomer($record, Auth::user());
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? (! empty($res['simulated']) ? "Simulasi buka isolir {$record->name}" : "Isolir {$record->name} dibuka") : 'Gagal buka isolir')
                            ->body($res['message'])
                            ->{$res['success'] ? (! empty($res['simulated']) ? 'info' : 'success') : 'danger'}()
                            ->send();
                    }),

                Action::make('link_secret')
                    ->label(fn (): string => filled($record->pppoe_username) ? 'Ganti Secret PPPoE' : 'Hubungkan Secret PPPoE')
                    ->icon(Heroicon::OutlinedLink)
                    ->color('info')
                    ->visible(fn (): bool => Auth::user()?->can('routers.manage') ?? false)
                    ->modalHeading(fn (): string => "Hubungkan Secret PPPoE - {$record->name}")
                    ->modalDescription('Hanya menyimpan hubungan di database web. Tidak mengubah router dan tidak membaca/menyimpan password secret.')
                    ->form([
                        Select::make('router_id')
                            ->label('Router MikroTik')
                            ->options(fn (): array => \App\Models\Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn () => $record->router_id ?? \App\Models\Router::query()->where('is_active', true)->orderBy('id')->value('id'))
                            ->live()
                            ->required(),
                        Select::make('pppoe_username')
                            ->label('Secret PPPoE (nama · profil · status · terakhir putus · komentar)')
                            ->searchable()
                            ->native(false)
                            ->options(function ($get) use ($record): array {
                                $routerId = $get('router_id');
                                $router = $routerId ? \App\Models\Router::query()->find((int) $routerId) : null;
                                if (! $router) {
                                    return [];
                                }
                                $res = app(\App\Services\MikroTik\CustomerRouterSyncService::class)->getSecretsWithStatus($router);
                                if (! $res['success']) {
                                    return [];
                                }
                                $options = [];
                                foreach ($res['secrets'] as $s) {
                                    $linkedId = $s['linked_customer_id'] ?? null;
                                    if ($linkedId !== null && (int) $linkedId !== (int) $record->id) {
                                        continue;
                                    }
                                    $st = $s['is_online'] ? 'Online' : 'Offline';
                                    $lo = $s['last_logged_out'] !== '' ? " · Putus: {$s['last_logged_out']}" : '';
                                    $cm = $s['comment'] !== '' ? " · {$s['comment']}" : '';
                                    $tag = $s['is_managed'] ? '' : ' [Manual Winbox]';
                                    $options[$s['name']] = "{$s['name']}{$tag} · {$s['profile']} · {$st}{$lo}{$cm}";
                                }

                                return $options;
                            })
                            ->required(),
                    ])
                    ->action(function (array $data) use ($record): void {
                        abort_unless(Auth::user()?->can('routers.manage') ?? false, 403);
                        $router = \App\Models\Router::query()->find((int) $data['router_id']);
                        if (! $router) {
                            Notification::make()->title('Router tidak ditemukan')->danger()->send();

                            return;
                        }
                        $service = app(\App\Services\MikroTik\CustomerRouterSyncService::class);
                        $secretsRes = $service->getSecretsWithStatus($router);
                        $live = $secretsRes['success']
                            ? collect($secretsRes['secrets'])->firstWhere('name', trim((string) $data['pppoe_username']))
                            : null;
                        $res = $service->linkSecret($record, $router, (string) $data['pppoe_username'], is_array($live) ? $live : null);
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? 'Secret berhasil dihubungkan' : 'Gagal menghubungkan secret')
                            ->body($res['message'])
                            ->{$res['success'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Action::make('unlink_secret')
                    ->label('Lepas Secret PPPoE')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => "Lepas Secret '{$record->pppoe_username}'?")
                    ->modalDescription("Hubungan antara {$record->name} dan secret '{$record->pppoe_username}' hanya dilepas di web. Data pelanggan dan secret di router tidak dihapus/diubah.")
                    ->visible(fn (): bool => filled($record->pppoe_username) && (Auth::user()?->can('routers.manage') ?? false))
                    ->action(function () use ($record): void {
                        abort_unless(Auth::user()?->can('routers.manage') ?? false, 403);
                        $res = app(\App\Services\MikroTik\CustomerRouterSyncService::class)->unlinkSecret($record);
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? 'Secret dilepas' : 'Gagal melepas secret')
                            ->body($res['message'])
                            ->{$res['success'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Action::make('refresh_live_status')
                    ->label('Cek Status & Trafik Router')
                    ->icon(Heroicon::OutlinedSignal)
                    ->color('success')
                    ->visible(fn (): bool => filled($record->pppoe_username) && $record->router_id !== null && (Auth::user()?->can('routers.manage') ?? false))
                    ->action(function () use ($record): void {
                        abort_unless(Auth::user()?->can('routers.manage') ?? false, 403);
                        $res = app(\App\Services\MikroTik\CustomerRouterSyncService::class)->refreshCustomerLiveStatus($record);
                        $this->record->refresh();
                        Notification::make()
                            ->title($res['success'] ? 'Status router diperbarui' : 'Gagal membaca status router')
                            ->body($res['message'])
                            ->{$res['success'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Action::make('sync_router')
                    ->label('Sinkron ke Router')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('info')
                    ->visible(fn (): bool => filled($record->pppoe_username) && (Auth::user()?->can('routers.manage') ?? false))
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
                        abort_unless(Auth::user()?->can('routers.manage') ?? false, 403);
                        SyncCustomerToRouterJob::dispatch($record->id, $data['sync_action'], Auth::id());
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

                Action::make('open_match_secrets')
                    ->label('Cocokkan Secret')
                    ->icon(Heroicon::OutlinedLink)
                    ->url(fn (): string => \App\Filament\Pages\MatchSecretsPage::getUrl($record->router_id ? ['router' => $record->router_id] : []))
                    ->visible(fn (): bool => Auth::user()?->can('routers.manage') ?? false),

                Action::make('open_monitoring')
                    ->label('Monitoring Router')
                    ->icon(Heroicon::OutlinedChartBarSquare)
                    ->url(fn (): string => RouterMonitoringPage::getUrl($record->router_id ? ['router' => $record->router_id] : []))
                    ->visible(fn (): bool => Auth::user()?->can('routers.manage') ?? false),
            ])
                ->label('Aksi')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray'),
        ];
    }
}
