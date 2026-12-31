<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\HotspotVoucherResource\Pages;
use App\Models\HotspotVoucher;
use App\Models\VoucherReseller;
use App\Services\Hotspot\HotspotVoucherService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class HotspotVoucherResource extends Resource
{
    protected static ?string $model = HotspotVoucher::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Hotspot & Voucher';

    protected static ?string $modelLabel = 'Voucher Hotspot';

    protected static ?string $pluralModelLabel = 'Daftar Voucher';

    protected static ?string $navigationLabel = 'Daftar Voucher';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('username')
                    ->label('Kode / Username')
                    ->searchable()
                    ->copyable()
                    ->description(fn (HotspotVoucher $record): ?string => $record->batch?->code),
                TextColumn::make('password')->label('Password')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('batch.code')->label('Batch')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('package.name')->label('Paket'),
                TextColumn::make('reseller.name')->label('Reseller')->placeholder('Langsung'),
                TextColumn::make('price')->label('Harga')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'Tersedia',
                        'sold' => 'Terjual',
                        'used' => 'Terpakai',
                        'expired' => 'Kedaluwarsa',
                        'disabled' => 'Nonaktif',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'info',
                        'sold' => 'success',
                        'used' => 'primary',
                        'expired' => 'warning',
                        'disabled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('expires_at')->label('Masa Aktif')->date('d M Y')->placeholder('-'),
                IconColumn::make('router_synced')->label('Router')->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'available' => 'Tersedia',
                    'sold' => 'Terjual',
                    'used' => 'Terpakai',
                    'expired' => 'Kedaluwarsa',
                    'disabled' => 'Nonaktif',
                ]),
                SelectFilter::make('voucher_package_id')->label('Paket')->relationship('package', 'name'),
                SelectFilter::make('reseller_id')->label('Reseller')->relationship('reseller', 'name'),
            ])
            ->recordActions([
                Action::make('mark_sold')
                    ->label('Terjual')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (HotspotVoucher $record): bool => $record->status === 'available')
                    ->form([
                        Select::make('reseller_id')
                            ->label('Reseller (Kosongkan jika penjualan langsung)')
                            ->options(fn (): array => VoucherReseller::query()->where('is_active', true)->pluck('name', 'id')->all())
                            ->placeholder('Penjualan langsung'),
                    ])
                    ->action(function (HotspotVoucher $record, array $data): void {
                        $reseller = ! empty($data['reseller_id']) ? VoucherReseller::query()->find($data['reseller_id']) : null;
                        app(HotspotVoucherService::class)->markSold($record, $reseller);
                        Notification::make()->title("Voucher {$record->username} ditandai terjual")->success()->send();
                    }),
                Action::make('disable')
                    ->label('Nonaktifkan')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (HotspotVoucher $record): bool => ! in_array($record->status, ['disabled', 'expired'], true))
                    ->action(function (HotspotVoucher $record): void {
                        $res = app(HotspotVoucherService::class)->disableVoucher($record, auth()->user());
                        Notification::make()
                            ->title("Voucher {$record->username} dinonaktifkan")
                            ->body($res['message'])
                            ->{$res['success'] ? 'success' : 'warning'}()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHotspotVouchers::route('/'),
        ];
    }
}
