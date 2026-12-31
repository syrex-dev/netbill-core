<?php

namespace App\Policies;

use App\Models\ImportBatch;
use App\Models\User;

class ImportBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers.import');
    }

    public function view(User $user, ImportBatch $batch): bool
    {
        return $user->can('customers.import');
    }

    public function create(User $user): bool
    {
        return $user->can('customers.import');
    }

    public function downloadErrors(User $user, ImportBatch $batch): bool
    {
        return $user->can('customers.import') && filled($batch->error_report_path);
    }

    public function delete(User $user, ImportBatch $batch): bool
    {
        return $user->isOwner();
    }
}
