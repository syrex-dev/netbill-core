<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Resources\CustomerResource;
use App\Jobs\SyncCustomerToRouterJob;
use App\Models\Router;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    protected function afterCreate(): void
    {
        CustomerResource::notifyIfSharedPhone($this->record);

        if (filled($this->record->pppoe_username) && ($this->record->router_id || Router::query()->where('is_active', true)->exists())) {
            SyncCustomerToRouterJob::dispatch($this->record->id, 'create', auth()->id());
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
