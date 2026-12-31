<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Enums\CustomerStatus;
use App\Filament\Resources\CustomerResource;
use App\Jobs\SyncCustomerToRouterJob;
use App\Models\Router;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected ?CustomerStatus $previousStatus = null;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->previousStatus = $this->record->status;
    }

    protected function afterSave(): void
    {
        CustomerResource::notifyIfSharedPhone($this->record);

        if (blank($this->record->pppoe_username) || (! $this->record->router_id && ! Router::query()->where('is_active', true)->exists())) {
            return;
        }

        if ($this->record->wasChanged('status')) {
            if ($this->record->status === CustomerStatus::Stopped) {
                SyncCustomerToRouterJob::dispatch($this->record->id, 'disable', auth()->id());

                return;
            }

            if ($this->record->status === CustomerStatus::Active && $this->previousStatus === CustomerStatus::Stopped) {
                SyncCustomerToRouterJob::dispatch($this->record->id, 'enable', auth()->id());

                return;
            }
        }

        if ($this->record->wasChanged('package_id') && $this->record->status === CustomerStatus::Active) {
            SyncCustomerToRouterJob::dispatch($this->record->id, 'update_profile', auth()->id());
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
