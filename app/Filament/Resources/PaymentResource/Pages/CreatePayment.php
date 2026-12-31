<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Enums\PaymentMethod;
use App\Filament\Resources\PaymentResource;
use App\Models\Customer;
use App\Services\Billing\PaymentService;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $customer = Customer::query()
            ->visibleTo(auth()->user())
            ->findOrFail($data['customer_id']);

        try {
            return app(PaymentService::class)->recordPayment(
                customer: $customer,
                amount: (int) $data['amount'],
                method: PaymentMethod::from($data['method']),
                receiver: auth()->user(),
                paidAt: isset($data['paid_at']) ? CarbonImmutable::parse($data['paid_at']) : now(),
                proofPath: $data['proof_path'] ?? null,
                notes: $data['notes'] ?? null,
            );
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mencatat pembayaran')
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
