<?php

namespace App\Filament\Resources\CollectorDepositResource\Pages;

use App\Filament\Resources\CollectorDepositResource;
use App\Models\User;
use App\Services\Billing\CollectorDepositService;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateCollectorDeposit extends CreateRecord
{
    protected static string $resource = CollectorDepositResource::class;

    protected static ?string $title = 'Terima Setoran Kolektor';

    protected function handleRecordCreation(array $data): Model
    {
        $collector = User::query()->findOrFail((int) $data['collector_id']);
        $depositedAt = isset($data['deposited_at']) ? Carbon::parse((string) $data['deposited_at']) : now();

        return app(CollectorDepositService::class)->recordDirectByAdmin(
            adminOrOwner: Auth::user(),
            collector: $collector,
            amount: (int) $data['amount'],
            method: (string) ($data['method'] ?? 'cash'),
            depositedAt: $depositedAt,
            proofPath: $data['proof_path'] ?? null,
            notes: $data['notes'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Setoran kolektor berhasil diterima & dicatat';
    }
}
