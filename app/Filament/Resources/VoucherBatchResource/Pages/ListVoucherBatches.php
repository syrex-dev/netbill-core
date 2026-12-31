<?php

namespace App\Filament\Resources\VoucherBatchResource\Pages;

use App\Filament\Resources\VoucherBatchResource;
use App\Models\Router;
use App\Models\VoucherPackage;
use App\Models\VoucherReseller;
use App\Services\Hotspot\HotspotVoucherService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListVoucherBatches extends ListRecords
{
    protected static string $resource = VoucherBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_batch')
                ->label('Generate Voucher Massal')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->form([
                    Select::make('voucher_package_id')
                        ->label('Paket Voucher')
                        ->options(fn (): array => VoucherPackage::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->required(),
                    Select::make('router_id')
                        ->label('Router MikroTik (Opsional)')
                        ->options(fn (): array => Router::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->placeholder('Simpan di web saja dulu'),
                    Select::make('reseller_id')
                        ->label('Reseller (Opsional — langsung ditandai terjual)')
                        ->options(fn (): array => VoucherReseller::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->placeholder('Penjualan langsung'),
                    TextInput::make('quantity')->label('Jumlah Voucher')->numeric()->integer()->minValue(1)->maxValue(500)->default(20)->required(),
                    TextInput::make('prefix')->label('Awalan Kode (Opsional)')->maxLength(6)->placeholder('TC'),
                    TextInput::make('code_length')->label('Panjang Kode Acak')->numeric()->integer()->minValue(4)->maxValue(10)->default(6)->required(),
                    Toggle::make('same_password')->label('Username & Password sama')->default(true),
                    Toggle::make('sync_to_router')->label('Antrekan pembuatan user ke router MikroTik')->default(false)
                        ->visible(fn (): bool => auth()->user()?->can('routers.manage') ?? false),
                    TextInput::make('notes')->label('Catatan')->maxLength(255),
                ])
                ->action(function (array $data): void {
                    $package = VoucherPackage::query()->findOrFail($data['voucher_package_id']);
                    $router = ! empty($data['router_id']) ? Router::query()->find($data['router_id']) : null;
                    $reseller = ! empty($data['reseller_id']) ? VoucherReseller::query()->find($data['reseller_id']) : null;
                    $sync = (bool) ($data['sync_to_router'] ?? false) && (auth()->user()?->can('routers.manage') ?? false);

                    $batch = app(HotspotVoucherService::class)->generateBatch(
                        package: $package,
                        quantity: (int) $data['quantity'],
                        router: $router,
                        reseller: $reseller,
                        creator: auth()->user(),
                        prefix: (string) ($data['prefix'] ?? ''),
                        codeLength: (int) $data['code_length'],
                        samePassword: (bool) ($data['same_password'] ?? true),
                        syncToRouter: $sync,
                        notes: $data['notes'] ?? null,
                    );

                    Notification::make()
                        ->title("Batch {$batch->code} berhasil dibuat ({$batch->quantity} voucher)")
                        ->body('Klik tombol Cetak untuk membuka lembar siap cetak A4.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
