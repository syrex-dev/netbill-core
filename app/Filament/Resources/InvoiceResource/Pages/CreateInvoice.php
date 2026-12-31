<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Enums\InvoiceType;
use App\Filament\Resources\InvoiceResource;
use App\Models\Customer;
use App\Services\Billing\BillingService;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $customer = Customer::query()->findOrFail($data['customer_id']);

        try {
            return app(BillingService::class)->createInvoice(
                customer: $customer,
                type: InvoiceType::from($data['type']),
                period: filled($data['period'] ?? null) ? trim((string) $data['period']) : null,
                dueDate: CarbonImmutable::parse($data['due_date']),
                items: array_values($data['items'] ?? []),
                notes: $data['notes'] ?? null,
                createdBy: auth()->id(),
            );
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal membuat tagihan')
                ->body($e->getMessage())
                ->danger()
                ->send();

            $this->halt();
            throw $e;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
