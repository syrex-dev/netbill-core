<?php

namespace App\Filament\Resources\VoucherResellerResource\Pages;

use App\Filament\Resources\VoucherResellerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVoucherResellers extends ListRecords
{
    protected static string $resource = VoucherResellerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Reseller')];
    }
}
