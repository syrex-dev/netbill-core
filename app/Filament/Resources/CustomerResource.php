<?php

namespace App\Filament\Resources;

use App\Enums\CustomerStatus;
use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Support\Money;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?string $modelLabel = 'Pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?string $navigationLabel = 'Daftar Pelanggan';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['area', 'collector', 'package', 'router']);
        $user = Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return $query->visibleTo($user);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Pelanggan')
                ->columns(2)
                ->components([
                    TextInput::make('code')
                        ->label('Kode Pelanggan')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Otomatis saat disimpan')
                        ->visibleOn('edit'),
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(150),
                    TextInput::make('phone')
                        ->label('Nomor WhatsApp')
                        ->tel()
                        ->required()
                        ->maxLength(20)
                        ->placeholder('081234567890')
                        ->helperText('Otomatis dinormalisasi ke format 62 saat disimpan.')
                        ->dehydrateStateUsing(fn (?string $state): string => PhoneNormalizer::normalize($state))
                        ->rule(fn () => function (string $attribute, $value, \Closure $fail): void {
                            $normalized = PhoneNormalizer::normalize($value);
                            if (! preg_match('/^62\d{8,15}$/', $normalized)) {
                                $fail('Nomor WhatsApp tidak valid. Gunakan format 08... atau 628....');
                            }
                        }),
                    Select::make('area_id')
                        ->label('Wilayah / ODP')
                        ->relationship('area', 'name')
                        ->getOptionLabelFromRecordUsing(fn (Area $record): string => $record->display_name)
                        ->searchable()
                        ->preload(),
                    Select::make('collector_id')
                        ->label('Kolektor Penagihan (Opsional)')
                        ->options(fn (): array => \App\Models\User::query()
                            ->where('is_active', true)
                            ->whereHas('roles', fn (Builder $q) => $q->where('name', \App\Enums\UserRole::Collector->value))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->placeholder('Ikuti pemetaan wilayah')
                        ->helperText('Bila diisi, pelanggan ini langsung masuk daftar door-to-door kolektor tersebut (mengungguli wilayah).'),
                    Select::make('odp_id')
                        ->label('ODP Terhubung')
                        ->relationship('odp', 'name')
                        ->getOptionLabelFromRecordUsing(fn (\App\Models\Odp $record): string => "{$record->code} - {$record->name} (sisa {$record->available_ports}/{$record->total_ports} port)")
                        ->searchable()
                        ->preload(),
                    TextInput::make('odp_port')
                        ->label('Nomor Port ODP')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(256),
                    TextInput::make('latitude')
                        ->label('Latitude GPS')
                        ->numeric(),
                    TextInput::make('longitude')
                        ->label('Longitude GPS')
                        ->numeric(),
                    Textarea::make('address')
                        ->label('Alamat Pemasangan')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Layanan & Penagihan')
                ->columns(2)
                ->components([
                    Select::make('package_id')
                        ->label('Paket Internet')
                        ->relationship('package', 'name', fn (Builder $query) => $query->where('is_active', true))
                        ->getOptionLabelFromRecordUsing(fn (Package $record): string => "{$record->name} ({$record->speed_mbps} Mbps - {$record->formatted_price})")
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('router_id')
                        ->label('Router MikroTik')
                        ->relationship('router', 'name', fn (Builder $query) => $query->where('is_active', true))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->placeholder('Gunakan router aktif default'),
                    Select::make('pppoe_secret_picker')
                        ->label('Pilih Secret PPPoE dari Router (Hanya Baca)')
                        ->placeholder('Cari nama secret, profil, atau komentar...')
                        ->searchable()
                        ->native(false)
                        ->dehydrated(false)
                        ->live()
                        ->visible(fn (): bool => Gate::allows('routers.manage'))
                        ->helperText('Menampilkan nama, profil, komentar, status online, dan terakhir putus. Password tidak pernah dibaca. Hanya menyimpan di web (router tidak diubah).')
                        ->options(function ($get, ?Customer $record): array {
                            $routerId = $get('router_id');
                            $router = $routerId
                                ? \App\Models\Router::query()->find((int) $routerId)
                                : \App\Models\Router::query()->where('is_active', true)->orderBy('id')->first();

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
                                if ($linkedId !== null && (int) $linkedId !== (int) ($record?->id ?? 0)) {
                                    continue;
                                }

                                $statusLabel = $s['is_online'] ? 'Online' : 'Offline';
                                $logoutLabel = $s['last_logged_out'] !== '' ? " · Putus: {$s['last_logged_out']}" : '';
                                $commentLabel = $s['comment'] !== '' ? " · {$s['comment']}" : '';
                                $tag = $s['is_managed'] ? '' : ' [Manual Winbox]';
                                $options[$s['name']] = "{$s['name']}{$tag} · {$s['profile']} · {$statusLabel}{$logoutLabel}{$commentLabel}";
                            }

                            return $options;
                        })
                        ->afterStateUpdated(function ($state, $set, $get): void {
                            if (blank($state)) {
                                return;
                            }
                            $set('pppoe_username', trim((string) $state));
                            if (blank($get('router_id'))) {
                                $defaultRouter = \App\Models\Router::query()->where('is_active', true)->orderBy('id')->first();
                                if ($defaultRouter) {
                                    $set('router_id', $defaultRouter->id);
                                }
                            }
                        }),
                    TextInput::make('pppoe_username')
                        ->label('Username PPPoE')
                        ->maxLength(100)
                        ->rule(fn ($get, ?Customer $record) => function (string $attribute, $value, \Closure $fail) use ($get, $record): void {
                            $clean = trim((string) $value);
                            if ($clean === '') {
                                return;
                            }
                            $routerId = (int) ($get('router_id') ?: 0);
                            $query = Customer::query()
                                ->whereRaw('COALESCE(router_id, 0) = ?', [$routerId])
                                ->where('pppoe_username', $clean);
                            if ($record) {
                                $query->where('id', '!=', $record->id);
                            }
                            $conflict = $query->first(['code', 'name']);
                            if ($conflict) {
                                $fail("Secret '{$clean}' sudah terhubung ke {$conflict->name} ({$conflict->code}) pada router yang sama.");
                            }
                        })
                        ->placeholder('Opsional, unik per router')
                        ->helperText('Kosongkan untuk melepas hubungan secret (hanya data web, tidak menghapus secret di router).'),
                    TextInput::make('due_day')
                        ->label('Tanggal Jatuh Tempo')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(31)
                        ->required()
                        ->helperText('Tanggal 29–31 memakai hari terakhir bulan bila tanggalnya tidak ada.'),
                    DatePicker::make('installed_at')
                        ->label('Tanggal Pasang')
                        ->default(now()),
                    Select::make('status')
                        ->label('Status Pelanggan')
                        ->options(CustomerStatus::options())
                        ->default(CustomerStatus::Active->value)
                        ->required()
                        ->live(),
                    TextInput::make('stop_reason')
                        ->label('Alasan Berhenti')
                        ->maxLength(255)
                        ->visible(fn ($get): bool => $get('status') === CustomerStatus::Stopped->value),
                ]),

            Section::make('Pengaturan Tambahan')
                ->columns(2)
                ->components([
                    Toggle::make('auto_isolation_enabled')
                        ->label('Aktifkan Isolir Otomatis')
                        ->helperText('Mati secara default. Jika aktif, pelanggan otomatis diisolir saat menunggak melewati masa tenggang.')
                        ->default(false)
                        ->inline(false),
                    Toggle::make('isolation_exempt')
                        ->label('Kecualikan dari Isolir')
                        ->helperText('Mengunci agar pelanggan tidak pernah diisolir otomatis maupun manual.')
                        ->inline(false),
                    Toggle::make('broadcast_opt_out')
                        ->label('Berhenti Menerima Pengumuman WA')
                        ->inline(false),
                    Textarea::make('notes')
                        ->label('Catatan Internal')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan Cepat')
                ->columns(['default' => 2, 'md' => 4])
                ->columnSpanFull()
                ->components([
                    TextEntry::make('arrears_summary')
                        ->label('Tunggakan Saat Ini')
                        ->state(function (Customer $record): string {
                            $due = (int) $record->invoices()
                                ->whereIn('status', ['unpaid', 'partial'])
                                ->get()
                                ->sum(fn ($i) => $i->remaining_amount);

                            return Money::formatRupiah($due);
                        })
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color(fn (Customer $record): string => $record->invoices()->whereIn('status', ['unpaid', 'partial'])->exists() ? 'danger' : 'success'),

                    TextEntry::make('paid_summary')
                        ->label('Total Sudah Dibayar')
                        ->state(fn (Customer $record): string => Money::formatRupiah((int) $record->payments()->whereNull('voided_at')->sum('amount')))
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color('success'),

                    TextEntry::make('credit_balance')
                        ->label(new \Illuminate\Support\HtmlString(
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

                    TextEntry::make('usage_summary')
                        ->label('Trafik 30 Hari')
                        ->state(function (Customer $record): string {
                            $row = $record->trafficSamples()
                                ->where('sampled_at', '>=', now()->subDays(30))
                                ->selectRaw('COALESCE(SUM(rx_delta_bytes + tx_delta_bytes), 0) as total_bytes')
                                ->first();
                            $bytes = (float) ($row?->total_bytes ?? 0);
                            if ($bytes >= 1073741824) {
                                return round($bytes / 1073741824, 2).' GB';
                            }
                            if ($bytes >= 1048576) {
                                return round($bytes / 1048576, 1).' MB';
                            }

                            return $bytes > 0 ? round($bytes / 1024, 1).' KB' : '-';
                        })
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold),
                ]),

            Grid::make(['default' => 1, 'lg' => 2])
                ->columnSpanFull()
                ->schema([
                    Section::make('Identitas & Lokasi')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('code')->label('Kode')->copyable()->weight(FontWeight::SemiBold),
                            TextEntry::make('status')
                                ->label('Status Pelanggan')
                                ->badge()
                                ->formatStateUsing(fn (CustomerStatus $state): string => $state->label())
                                ->color(fn (CustomerStatus $state): string => $state->color()),
                            TextEntry::make('phone')
                                ->label('WhatsApp')
                                ->copyable()
                                ->url(fn (Customer $record): string => 'https://wa.me/'.$record->phone, shouldOpenInNewTab: true)
                                ->color('success'),
                            TextEntry::make('area.display_name')->label('Wilayah')->placeholder('-'),
                            TextEntry::make('collector.name')
                                ->label('Kolektor Penagihan')
                                ->placeholder('Ikuti pemetaan wilayah')
                                ->badge(fn (Customer $record): bool => $record->collector_id !== null)
                                ->color('info'),
                            TextEntry::make('odp_summary')
                                ->label('ODP & Port')
                                ->state(fn (Customer $record): string => $record->odp
                                    ? "{$record->odp->code} · Port ".($record->odp_port ?: '-')
                                    : '-'),
                            TextEntry::make('gps_link')
                                ->label('Koordinat GPS')
                                ->state(fn (Customer $record): string => $record->latitude !== null && $record->longitude !== null
                                    ? number_format((float) $record->latitude, 5).', '.number_format((float) $record->longitude, 5)
                                    : '-')
                                ->url(fn (Customer $record): ?string => $record->latitude !== null && $record->longitude !== null
                                    ? "https://maps.google.com/?q={$record->latitude},{$record->longitude}"
                                    : null, shouldOpenInNewTab: true)
                                ->color(fn (Customer $record): string => $record->latitude !== null ? 'info' : 'gray'),
                            TextEntry::make('address')->label('Alamat Pemasangan')->columnSpanFull(),
                            TextEntry::make('notes')->label('Catatan Internal')->placeholder('-')->columnSpanFull(),
                        ]),

                    Section::make('Layanan, Jaringan & Status')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('package.name')->label('Paket Internet')->weight(FontWeight::SemiBold),
                            TextEntry::make('package.price')
                                ->label('Tarif Bulanan')
                                ->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                            TextEntry::make('due_day')
                                ->label('Jatuh Tempo')
                                ->formatStateUsing(fn ($state): string => "Tanggal {$state}"),
                            TextEntry::make('installed_at')->label('Tanggal Pasang')->date('d M Y')->placeholder('-'),
                            TextEntry::make('router.name')->label('Router MikroTik')->placeholder('Default aktif'),
                            TextEntry::make('pppoe_username')->label('Username PPPoE')->placeholder('-')->copyable(),
                            TextEntry::make('pppoe_password')
                                ->label('Password PPPoE (Dibuat Aplikasi)')
                                ->placeholder('-')
                                ->copyable()
                                ->visible(fn (Customer $record): bool => filled($record->pppoe_password) && Gate::allows('routers.manage'))
                                ->helperText('Disimpan terenkripsi. Hanya ditampilkan untuk pengelola router saat setting ONT.'),
                            TextEntry::make('original_pppoe_profile')
                                ->label('Profil Asli Sebelum Isolir')
                                ->badge()
                                ->color('warning')
                                ->visible(fn (Customer $record): bool => filled($record->original_pppoe_profile)),
                            TextEntry::make('auto_isolation_enabled')
                                ->label('Isolir Otomatis')
                                ->badge()
                                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Mati (Default)')
                                ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),
                            TextEntry::make('is_online')
                                ->label('Status Koneksi')
                                ->badge()
                                ->formatStateUsing(fn (?bool $state): string => $state ? 'Online' : 'Offline')
                                ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                            TextEntry::make('last_seen_at')->label('Terakhir Online')->dateTime('d M Y H:i')->placeholder('-'),
                            TextEntry::make('last_ip_address')->label('IP Terakhir')->placeholder('-')->copyable(),
                            TextEntry::make('last_caller_id')->label('MAC / Caller ID')->placeholder('-')->copyable(),
                            TextEntry::make('isolation_exempt')
                                ->label('Kecuali Isolir')
                                ->badge()
                                ->formatStateUsing(fn (bool $state): string => $state ? 'Dikecualikan' : 'Normal')
                                ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),
                            TextEntry::make('broadcast_opt_out')
                                ->label('Pengumuman WA')
                                ->badge()
                                ->formatStateUsing(fn (bool $state): string => $state ? 'Berhenti' : 'Aktif')
                                ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                            TextEntry::make('stop_reason')
                                ->label('Alasan Berhenti')
                                ->visible(fn (Customer $record): bool => $record->status === CustomerStatus::Stopped)
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')
                    ->label('Nama Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Customer $record): string => $record->code.' · '.$record->phone),
                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('area.name')
                    ->label('Wilayah')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('collector.name')
                    ->label('Kolektor')
                    ->sortable()
                    ->placeholder('Ikut wilayah')
                    ->toggleable(),
                TextColumn::make('package.name')
                    ->label('Paket')
                    ->sortable()
                    ->description(fn (Customer $record): string => $record->package ? Money::formatRupiah($record->package->price) : '-')
                    ->toggleable(),
                TextColumn::make('due_day')
                    ->label('Jatuh Tempo')
                    ->formatStateUsing(fn ($state): string => "Tgl {$state}")
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('pppoe_username')
                    ->label('PPPoE')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('is_online')
                    ->label('Koneksi')
                    ->badge()
                    ->formatStateUsing(fn (?bool $state): string => $state ? 'Online' : 'Offline')
                    ->color(fn (?bool $state): string => $state ? 'success' : 'gray')
                    ->toggleable(),
                TextColumn::make('last_seen_at')
                    ->label('Terakhir Online')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (CustomerStatus $state): string => $state->label())
                    ->color(fn (CustomerStatus $state): string => $state->color())
                    ->sortable(),
            ])
            ->defaultSort('code')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(CustomerStatus::options()),
                SelectFilter::make('area_id')
                    ->label('Wilayah')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('package_id')
                    ->label('Paket')
                    ->relationship('package', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('due_day')
                    ->label('Tanggal Jatuh Tempo')
                    ->options(collect(range(1, 31))->mapWithKeys(fn (int $d): array => [$d => "Tanggal {$d}"])->all()),
                TernaryFilter::make('isolation_exempt')
                    ->label('Kecuali Isolir'),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat Detail'),
                EditAction::make()->iconButton()->tooltip('Ubah'),
                ActionGroup::make([
                    Action::make('isolate')
                        ->label('Isolir')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading(fn (Customer $record): string => "Konfirmasi Isolir: {$record->name}")
                        ->modalDescription(function (Customer $record): string {
                            $info = app(\App\Services\MikroTik\IsolationService::class)->inspectSecretForConfirmation($record);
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
                        ->authorize(fn (Customer $record): bool => Gate::allows('update', $record))
                        ->visible(fn (Customer $record): bool => $record->status === CustomerStatus::Active
                            && ! $record->isolation_exempt
                            && Gate::allows('customers.update'))
                        ->action(function (Customer $record): void {
                            abort_unless(Gate::allows('update', $record), 403);
                            $res = app(\App\Services\MikroTik\IsolationService::class)->isolateCustomer($record, Auth::user());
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
                        ->authorize(fn (Customer $record): bool => Gate::allows('update', $record))
                        ->visible(fn (Customer $record): bool => $record->status === CustomerStatus::Isolated
                            && Gate::allows('customers.update'))
                        ->action(function (Customer $record): void {
                            abort_unless(Gate::allows('update', $record), 403);
                            $res = app(\App\Services\MikroTik\IsolationService::class)->unisolateCustomer($record, Auth::user());
                            Notification::make()
                                ->title($res['success'] ? (! empty($res['simulated']) ? "Simulasi buka isolir {$record->name}" : "Isolir {$record->name} dibuka") : 'Gagal buka isolir')
                                ->body($res['message'])
                                ->{$res['success'] ? (! empty($res['simulated']) ? 'info' : 'success') : 'danger'}()
                                ->send();
                        }),
                    Action::make('sync_router')
                        ->label('Sinkron Router')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->color('info')
                        ->authorize(fn (): bool => Gate::allows('routers.manage'))
                        ->visible(fn (Customer $record): bool => filled($record->pppoe_username)
                            && Gate::allows('routers.manage'))
                        ->form([
                            Select::make('sync_action')
                                ->label('Aksi ke Router MikroTik')
                                ->options([
                                    'create' => 'Buat PPPoE Secret Baru',
                                    'update_profile' => 'Samakan Profil PPPoE',
                                    'disable' => 'Nonaktifkan Secret (Jangan Hapus)',
                                    'enable' => 'Aktifkan Kembali Secret',
                                ])
                                ->default(fn (Customer $record): string => $record->status === CustomerStatus::Stopped ? 'disable' : 'update_profile')
                                ->required(),
                        ])
                        ->requiresConfirmation()
                        ->action(function (Customer $record, array $data): void {
                            abort_unless(Gate::allows('routers.manage'), 403);
                            \App\Jobs\SyncCustomerToRouterJob::dispatch($record->id, $data['sync_action'], Auth::id());
                            Notification::make()
                                ->title("Sinkronisasi router untuk {$record->name} diantrekan")
                                ->body('Hasil perintah dapat dipantau pada menu Log MikroTik.')
                                ->success()
                                ->send();
                        }),
                ])->tooltip('Aksi Lainnya'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('change_status')
                        ->label('Ubah Status')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->authorize(fn (): bool => Gate::allows('customers.update'))
                        ->visible(fn (): bool => Gate::allows('customers.update'))
                        ->form([
                            Select::make('status')
                                ->label('Status Baru')
                                ->options(CustomerStatus::options())
                                ->required(),
                            TextInput::make('stop_reason')
                                ->label('Alasan Berhenti (jika status Berhenti)')
                                ->maxLength(255),
                            Toggle::make('sync_to_router')
                                ->label('Antrekan sinkronisasi status ke router MikroTik')
                                ->helperText('Secret pelanggan berhenti hanya dinonaktifkan, tidak dihapus. Hanya secret berpenanda TantriCell yang diproses.')
                                ->default(false)
                                ->visible(fn (): bool => Gate::allows('routers.manage')),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            abort_unless(Gate::allows('customers.update'), 403);
                            $status = CustomerStatus::from($data['status']);
                            $shouldSync = (bool) ($data['sync_to_router'] ?? false) && Gate::allows('routers.manage');
                            $synced = 0;

                            $records->each(function (Customer $customer) use ($status, $data, $shouldSync, &$synced): void {
                                $customer->status = $status;
                                if ($status === CustomerStatus::Stopped) {
                                    $customer->stop_reason = $data['stop_reason'] ?? null;
                                    $customer->stopped_at = $customer->stopped_at ?? now()->toDateString();
                                }
                                $customer->save();

                                if ($shouldSync && filled($customer->pppoe_username)) {
                                    $action = $status === CustomerStatus::Stopped ? 'disable' : ($status === CustomerStatus::Active ? 'enable' : 'update_profile');
                                    \App\Jobs\SyncCustomerToRouterJob::dispatch($customer->id, $action, Auth::id());
                                    $synced++;
                                }
                            });

                            $suffix = $synced > 0 ? " ({$synced} perintah router diantrekan.)" : '';
                            Notification::make()
                                ->title("Status {$records->count()} pelanggan diperbarui menjadi {$status->label()}.{$suffix}")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('change_area')
                        ->label('Pindah Wilayah')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->authorize(fn (): bool => Gate::allows('customers.update'))
                        ->visible(fn (): bool => Gate::allows('customers.update'))
                        ->form([
                            Select::make('area_id')
                                ->label('Wilayah Baru')
                                ->options(fn (): array => Area::query()->orderBy('name')->get()->pluck('display_name', 'id')->all())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            abort_unless(Gate::allows('customers.update'), 403);
                            $records->each(function (Customer $customer) use ($data): void {
                                $customer->update(['area_id' => $data['area_id']]);
                            });

                            Notification::make()
                                ->title("Wilayah {$records->count()} pelanggan berhasil diperbarui.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('assign_collector')
                        ->label('Tugaskan Kolektor')
                        ->icon(Heroicon::OutlinedUserCircle)
                        ->authorize(fn (): bool => Gate::allows('customers.update'))
                        ->visible(fn (): bool => Gate::allows('customers.update'))
                        ->form([
                            Select::make('collector_id')
                                ->label('Kolektor Penagihan')
                                ->options(fn (): array => \App\Models\User::query()
                                    ->where('is_active', true)
                                    ->whereHas('roles', fn (Builder $q) => $q->where('name', \App\Enums\UserRole::Collector->value))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->placeholder('Kosongkan (kembali ikuti wilayah)'),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            abort_unless(Gate::allows('customers.update'), 403);
                            $collectorId = ! empty($data['collector_id']) ? (int) $data['collector_id'] : null;
                            $records->each(function (Customer $customer) use ($collectorId): void {
                                $customer->update(['collector_id' => $collectorId]);
                            });

                            Notification::make()
                                ->title($collectorId
                                    ? "Kolektor berhasil ditugaskan ke {$records->count()} pelanggan."
                                    : "{$records->count()} pelanggan dikembalikan ke pemetaan wilayah.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('change_package')
                        ->label('Ubah Paket')
                        ->icon(Heroicon::OutlinedWifi)
                        ->authorize(fn (): bool => Gate::allows('customers.update'))
                        ->visible(fn (): bool => Gate::allows('customers.update'))
                        ->form([
                            Select::make('package_id')
                                ->label('Paket Baru')
                                ->options(fn (): array => Package::query()->where('is_active', true)->orderBy('speed_mbps')->pluck('name', 'id')->all())
                                ->searchable()
                                ->required(),
                            Toggle::make('sync_to_router')
                                ->label('Antrekan perubahan profil PPPoE ke router MikroTik')
                                ->helperText('Hanya secret berpenanda TantriCell yang diubah.')
                                ->default(false)
                                ->visible(fn (): bool => Gate::allows('routers.manage')),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            abort_unless(Gate::allows('customers.update'), 403);
                            $shouldSync = (bool) ($data['sync_to_router'] ?? false) && Gate::allows('routers.manage');
                            $synced = 0;

                            $records->each(function (Customer $customer) use ($data, $shouldSync, &$synced): void {
                                $customer->update(['package_id' => $data['package_id']]);

                                if ($shouldSync && filled($customer->pppoe_username) && $customer->status === CustomerStatus::Active) {
                                    \App\Jobs\SyncCustomerToRouterJob::dispatch($customer->id, 'update_profile', Auth::id());
                                    $synced++;
                                }
                            });

                            $suffix = $synced > 0 ? " ({$synced} perintah router diantrekan.)" : '';
                            Notification::make()
                                ->title("Paket {$records->count()} pelanggan berhasil diperbarui.{$suffix}")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CustomerResource\RelationManagers\InvoicesRelationManager::class,
            CustomerResource\RelationManagers\PaymentsRelationManager::class,
            CustomerResource\RelationManagers\MessagesRelationManager::class,
            CustomerResource\RelationManagers\TicketsRelationManager::class,
            CustomerResource\RelationManagers\SessionEventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'view' => Pages\ViewCustomer::route('/{record}'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }

    /**
     * Peringatan non-blokir jika nomor WA sama dipakai pelanggan bernama berbeda.
     */
    public static function notifyIfSharedPhone(Customer $customer): void
    {
        $duplicates = Customer::query()
            ->where('id', '!=', $customer->id)
            ->where('phone', $customer->phone)
            ->whereRaw('LOWER(TRIM(name)) <> ?', [mb_strtolower(trim($customer->name))])
            ->pluck('name');

        if ($duplicates->isNotEmpty()) {
            Notification::make()
                ->title('Peringatan: Nomor WhatsApp digunakan pelanggan lain')
                ->body("Nomor {$customer->phone} juga terdaftar atas nama: {$duplicates->implode(', ')}.")
                ->warning()
                ->persistent()
                ->send();
        }
    }
}
