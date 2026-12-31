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
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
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

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kredensial Router MikroTik')
                ->description('Password disimpan terenkripsi. Gunakan API-SSL (port 8729) melalui WireGuard dan mulai dari mode baca saja.')
                ->columns(2)
                ->components([
                    TextInput::make('name')->label('Nama Router')->required()->maxLength(100)->placeholder('RB5009 Utama'),
                    TextInput::make('host')->label('Host / IP Tunnel WireGuard')->required()->maxLength(255)->placeholder('10.77.0.1'),
                    TextInput::make('port')->label('Port API')->numeric()->integer()->default(8729)->required(),
                    TextInput::make('winbox_port')->label('Port Winbox')->numeric()->integer()->default(8291)->required(),
                    Toggle::make('use_ssl')->label('Gunakan API-SSL (Disarankan)')->default(true)->inline(false),
                    Toggle::make('verify_ssl')->label('Verifikasi Ketat Sertifikat SSL')->default(false)->inline(false)
                        ->helperText('Nonaktifkan bila memakai sertifikat self-signed bawaan MikroTik di dalam WireGuard.'),
                    TextInput::make('username')->label('Username API Khusus')->required()->maxLength(100)->default('tantricell-api'),
                    TextInput::make('password')
                        ->label('Password API')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText('Kosongkan saat edit jika tidak ingin mengubah password.'),
                    TextInput::make('isolation_profile')
                        ->label('Nama Profil PPPoE Isolir')
                        ->maxLength(100)
                        ->placeholder('isolir'),
                    TextInput::make('managed_comment_prefix')
                        ->label('Prefix Komentar Kepemilikan')
                        ->default('TantriCell')
                        ->maxLength(50)
                        ->helperText('Hanya secret berawalan komentar ini yang dikelola aplikasi.'),
                    Toggle::make('read_only')
                        ->label('Mode Baca Saja (Aman)')
                        ->default(true)
                        ->inline(false)
                        ->helperText('Saat aktif, seluruh perintah ubah/isolir ke router ini ditolak.'),
                    Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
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
                IconColumn::make('read_only')->label('Baca Saja')->boolean(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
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
