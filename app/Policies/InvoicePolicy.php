<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if (! $user->can('invoices.view')) {
            return false;
        }

        if ($user->isCollectorOnly()) {
            $areaId = $invoice->customer?->area_id;

            return $areaId !== null && $user->assignedAreas()->whereKey($areaId)->exists();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.manage');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.manage');
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.manage');
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
