<?php

namespace App\Filament\Resources\VoucherPackageResource\Pages;

use App\Filament\Resources\VoucherPackageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVoucherPackages extends ListRecords
{
    protected static string $resource = VoucherPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Paket Voucher')];
    }
}
