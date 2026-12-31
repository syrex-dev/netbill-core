<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.record') || $user->can('payments.record_cash');
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->can('payments.record')) {
            return true;
        }

        if ($user->can('payments.record_cash')) {
            $areaId = $payment->customer?->area_id;

            return $areaId !== null && $user->assignedAreas()->whereKey($areaId)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('payments.record') || $user->can('payments.record_cash');
    }

    /**
     * PRD 5.6: Pembayaran tidak bisa diubah atau dihapus, hanya dibatalkan oleh Owner.
     */
    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function void(User $user, Payment $payment): bool
    {
        return $user->can('payments.void') && ! $payment->isVoided();
    }
}
