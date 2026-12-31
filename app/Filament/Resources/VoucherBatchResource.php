<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\VoucherBatchResource\Pages;
use App\Jobs\SyncHotspotVoucherToRouterJob;
use App\Models\VoucherBatch;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VoucherBatchResource extends Resource
{
    protected static ?string $model = VoucherBatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Hotspot & Voucher';

    protected static ?string $modelLabel = 'Batch Voucher';

    protected static ?string $pluralModelLabel = 'Generate & Batch Voucher';

    protected static ?string $navigationLabel = 'Generate Batch';

    protected static ?int $navigationSort = 3;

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
                TextColumn::make('code')->label('Kode Batch')->searchable()->sortable()->copyable(),
                TextColumn::make('package.name')->label('Paket'),
                TextColumn::make('router.name')->label('Router')->placeholder('-'),
                TextColumn::make('reseller.name')->label('Reseller')->placeholder('Langsung'),
                TextColumn::make('quantity')->label('Jumlah'),
                TextColumn::make('unit_price')->label('Harga')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                IconColumn::make('synced_to_router')->label('Tersinkron')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('print')
                    ->label('Cetak')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (VoucherBatch $record): string => route('admin.downloads.hotspot-batch.print', $record))
                    ->openUrlInNewTab(),
                Action::make('sync_router')
                    ->label('Sinkron Router')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (VoucherBatch $record): bool => $record->router_id !== null && ! $record->synced_to_router && (auth()->user()?->can('routers.manage') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('routers.manage') ?? false)
                    ->action(function (VoucherBatch $record): void {
                        abort_unless(auth()->user()?->can('routers.manage') ?? false, 403);
                        SyncHotspotVoucherToRouterJob::dispatch($record->id, auth()->id());
                        Notification::make()
                            ->title("Batch {$record->code} diantrekan ke router")
                            ->body('Pantau hasilnya di menu Log MikroTik.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVoucherBatches::route('/'),
        ];
    }
}
