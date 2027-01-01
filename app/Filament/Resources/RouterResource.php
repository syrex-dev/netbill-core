<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RouterResource\Pages;
use App\Models\Router;
use App\Services\MikroTik\IsolationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RouterResource extends Resource
{
    protected static ?string $model = Router::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Router MikroTik';

    protected static ?string $pluralModelLabel = 'Router MikroTik';

    protected static ?string $navigationLabel = 'Router MikroTik';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Grid::make(1)
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->schema([
                            Section::make('Identitas & Alamat Koneksi')
                                ->description('Gunakan alamat IP tunnel WireGuard agar port API dan Winbox tidak terbuka ke internet.')
                                ->columns(['default' => 1, 'md' => 2])
                                ->components([
                                    TextInput::make('name')
                                        ->label('Nama Router')
                                        ->required()
                                        ->maxLength(100)
                                        ->placeholder('RB5009 Utama'),
                                    TextInput::make('host')
                                        ->label('Host / IP Tunnel WireGuard')
                                        ->required()
                                        ->maxLength(255)
                                        ->live(onBlur: true)
                                        ->placeholder('10.77.0.1'),
                                    TextInput::make('port')
                                        ->label('Port API')
                                        ->numeric()
                                        ->integer()
                                        ->default(8729)
                                        ->minValue(1)
                                        ->maxValue(65535)
                                        ->live(onBlur: true)
                                        ->required()
                                        ->helperText('8729 untuk API-SSL, 8728 untuk API biasa.'),
                                    TextInput::make('winbox_port')
                                        ->label('Port Winbox')
                                        ->numeric()
                                        ->integer()
                                        ->default(8291)
                                        ->minValue(1)
                                        ->maxValue(65535)
                                        ->live(onBlur: true)
                                        ->required()
                                        ->helperText('Dipakai tombol "Salin Winbox".'),
                                    Placeholder::make('connection_preview')
                                        ->label('Pratinjau Alamat')
                                        ->columnSpanFull()
                                        ->content(function ($get): string {
                                            $host = trim((string) ($get('host') ?? '')) ?: '10.77.0.1';
                                            $port = (int) ($get('port') ?? 8729);
                                            $ssl = (bool) ($get('use_ssl') ?? true);
                                            $wbPort = (int) ($get('winbox_port') ?? 8291);
                                            $wb = $wbPort === 8291 ? $host : "{$host}:{$wbPort}";

                                            return 'API: '.($ssl ? 'ssl://' : 'tcp://')."{$host}:{$port}   ·   Winbox: {$wb}";
                                        }),
                                ]),

                            Section::make('Autentikasi API & Keamanan SSL')
                                ->description('Password API disimpan terenkripsi di database. Gunakan user khusus berhak minimal (bukan admin).')
                                ->columns(['default' => 1, 'md' => 2])
                                ->components([
                                    TextInput::make('username')
                                        ->label('Username API Khusus')
                                        ->required()
                                        ->maxLength(100)
                                        ->default('tantricell-api')
                                        ->helperText('Harus sesuai nama user di skrip Winbox.'),
                                    TextInput::make('password')
                                        ->label('Password API')
                                        ->password()
                                        ->revealable()
                                        ->required(fn (string $operation): bool => $operation === 'create')
                                        ->dehydrated(fn (?string $state): bool => filled($state))
                                        ->helperText('Kosongkan saat edit jika tidak ingin mengubah password.'),
                                    Toggle::make('use_ssl')
                                        ->label('Gunakan API-SSL (Disarankan)')
                                        ->default(true)
                                        ->inline(false)
                                        ->live()
                                        ->afterStateUpdated(function (bool $state, $set, $get): void {
                                            $currentPort = (int) ($get('port') ?? 0);
                                            if ($state && $currentPort === 8728) {
                                                $set('port', 8729);
                                            } elseif (! $state && $currentPort === 8729) {
                                                $set('port', 8728);
                                            }
                                        })
                                        ->helperText(fn ($get): string => (bool) ($get('use_ssl') ?? true)
                                            ? 'Koneksi terenkripsi TLS (port 8729).'
                                            : 'Peringatan: tanpa SSL, data login dikirim plaintext - hanya aman di dalam WireGuard.'),
                                    Toggle::make('verify_ssl')
                                        ->label('Verifikasi Ketat Sertifikat SSL')
                                        ->default(true)
                                        ->inline(false)
                                        ->visible(fn ($get): bool => (bool) ($get('use_ssl') ?? true))
                                        ->helperText('Disarankan aktif. Hanya matikan sementara jika memakai sertifikat self-signed bawaan MikroTik di dalam WireGuard.'),
                                ]),

                            Section::make('Integrasi PPPoE & Penanda Kepemilikan')
                                ->description('Melindungi secret yang dibuat manual di Winbox agar tidak pernah berubah atau terhapus otomatis.')
                                ->columns(['default' => 1, 'md' => 2])
                                ->components([
                                    TextInput::make('isolation_profile')
                                        ->label('Nama Profil PPPoE Isolir')
                                        ->maxLength(100)
                                        ->placeholder('isolir')
                                        ->helperText('Harus sama persis dengan nama profil di /ppp/profile.'),
                                    TextInput::make('managed_comment_prefix')
                                        ->label('Prefix Komentar Kepemilikan')
                                        ->default('TantriCell')
                                        ->required()
                                        ->maxLength(50)
                                        ->helperText('Hanya secret berawalan komentar ini yang dikelola aplikasi.'),
                                ]),
                        ]),

                    Grid::make(1)
                        ->columnSpan(1)
                        ->schema([
                            Section::make('Status & Proteksi Router')
                                ->components([
                                    Toggle::make('read_only')
                                        ->label('Mode Baca Saja (Aman)')
                                        ->default(true)
                                        ->inline(false)
                                        ->helperText('Saat aktif, seluruh perintah ubah/isolir/buat secret/backup file ditolak. Disarankan aktif saat awal setup.'),
                                    Toggle::make('is_active')
                                        ->label('Router Aktif')
                                        ->default(true)
                                        ->inline(false)
                                        ->helperText('Router nonaktif dilewati oleh scheduler monitoring & isolir otomatis.'),
                                ]),

                            Section::make('Checklist Keamanan RB5009')
                                ->description('Target: RB5009UG+S+ · RouterOS v7.20.7')
                                ->components([
                                    Placeholder::make('security_checklist')
                                        ->hiddenLabel()
                                        ->content(new \Illuminate\Support\HtmlString(
                                            '<ul style="margin:0;padding-left:1.1rem;font-size:0.82rem;line-height:1.65;color:var(--tc-text-muted);">'
                                            .'<li>Backup <code>.backup</code> &amp; export <code>.rsc</code> sebelum perubahan.</li>'
                                            .'<li>Sambung via <strong>WireGuard</strong>, tutup port 8728/8729/8291/22 dari WAN.</li>'
                                            .'<li>Hak minimal user API: <code>read,api</code> (opsional <code>test</code> untuk Ping).</li>'
                                            .'<li>Password secret PPPoE tidak pernah dibaca atau disimpan.</li>'
                                            .'</ul>'
                                        )),
                                    Placeholder::make('script_hint')
                                        ->label('Langkah Berikutnya')
                                        ->content('Setelah disimpan, Anda akan langsung diarahkan ke halaman Inspeksi Router berisi Skrip Terminal Winbox siap salin dan tombol Uji Koneksi.'),
                                ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Router $record): ?string => $record->last_board_name ? "{$record->last_board_name} · {$record->last_routeros_version}" : null),
                TextColumn::make('host')
                    ->label('Alamat API')
                    ->formatStateUsing(fn (Router $record): string => ($record->use_ssl ? 'ssl://' : '')."{$record->host}:{$record->port}"),
                TextColumn::make('winbox_address')
                    ->label('Alamat Winbox')
                    ->copyable()
                    ->copyMessage('Alamat Winbox disalin!')
                    ->tooltip('Klik untuk menyalin alamat ke Winbox'),
                IconColumn::make('read_only')->label('Baca Saja')->boolean()->alignCenter(),
                IconColumn::make('is_active')->label('Aktif')->boolean()->alignCenter(),
                TextColumn::make('last_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'online' => 'Online',
                        'simulated' => 'Simulasi',
                        'offline' => 'Offline',
                        default => 'Belum diuji',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'online' => 'success',
                        'simulated' => 'info',
                        'offline' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('last_cpu_load')
                    ->label('CPU')
                    ->formatStateUsing(fn ($state): string => $state !== null ? "{$state}%" : '-')
                    ->toggleable(),
                TextColumn::make('last_checked_at')->label('Terakhir Dicek')->dateTime('d M Y H:i')->placeholder('-'),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Inspeksi'),
                Action::make('test_connection')
                    ->label('Uji')
                    ->icon(Heroicon::OutlinedSignal)
                    ->color('info')
                    ->button()
                    ->size('xs')
                    ->authorize(fn (Router $record): bool => auth()->user()?->can('view', $record) ?? false)
                    ->action(function (Router $record): void {
                        $log = app(IsolationService::class)->testConnection($record, auth()->user());

                        Notification::make()
                            ->title($log->result === 'success' ? 'Uji koneksi berhasil' : 'Uji koneksi gagal')
                            ->body($log->message)
                            ->{$log->result === 'success' ? 'success' : 'danger'}()
                            ->send();
                    }),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->tooltip('Aksi Lainnya'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRouters::route('/'),
            'create' => Pages\CreateRouter::route('/create'),
            'view' => Pages\ViewRouter::route('/{record}'),
            'edit' => Pages\EditRouter::route('/{record}/edit'),
        ];
    }
}
