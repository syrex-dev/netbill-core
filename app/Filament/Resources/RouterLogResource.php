<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RouterLogResource\Pages;
use App\Models\RouterLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class RouterLogResource extends Resource
{
    protected static ?string $model = RouterLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Log MikroTik';

    protected static ?string $pluralModelLabel = 'Log Perintah MikroTik';

    protected static ?string $navigationLabel = 'Log MikroTik';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('routers.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('router.name')->label('Router')->placeholder('-'),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable()->placeholder('-'),
                TextColumn::make('pppoe_username')->label('PPPoE')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'test_connection' => 'Uji Koneksi',
                        'isolate' => 'Isolir',
                        'unisolate' => 'Buka Isolir',
                        'sync_create' => 'Buat Secret',
                        'sync_update_profile' => 'Ganti Profil',
                        'sync_disable' => 'Nonaktifkan Secret',
                        'sync_enable' => 'Aktifkan Secret',
                        'hotspot_sync_batch' => 'Sinkron Voucher',
                        'hotspot_disable' => 'Nonaktif Voucher',
                        default => $state,
                    }),
                IconColumn::make('simulated')->label('Simulasi')->boolean(),
                TextColumn::make('result')
                    ->label('Hasil')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'success' ? 'Berhasil' : 'Gagal')
                    ->color(fn (string $state): string => $state === 'success' ? 'success' : 'danger'),
                TextColumn::make('message')->label('Pesan')->limit(45)->tooltip(fn (RouterLog $record): string => (string) $record->message),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options([
                        'test_connection' => 'Uji Koneksi',
                        'isolate' => 'Isolir',
                        'unisolate' => 'Buka Isolir',
                        'sync_create' => 'Buat Secret',
                        'sync_update_profile' => 'Ganti Profil',
                        'sync_disable' => 'Nonaktifkan Secret',
                        'sync_enable' => 'Aktifkan Secret',
                        'hotspot_sync_batch' => 'Sinkron Voucher',
                        'hotspot_disable' => 'Nonaktif Voucher',
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRouterLogs::route('/'),
        ];
    }
}
