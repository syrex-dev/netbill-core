<?php

namespace App\Jobs;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\User;
use App\Services\MikroTik\IsolationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class UnisolateCustomerJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 1800];

    public int $timeout = 60;

    public function __construct(
        public int $customerId,
        public ?int $actorId = null,
    ) {}

    public function handle(IsolationService $isolation): void
    {
        $customer = Customer::query()->find($this->customerId);
        if (! $customer || $customer->status !== CustomerStatus::Isolated) {
            return;
        }

        $actor = $this->actorId ? User::query()->find($this->actorId) : null;
        $success = $isolation->unisolateIfSettled($customer, $actor);

        if (! $success) {
            $customer->refresh();
            // Hanya retry bila pelanggan masih berstatus Isolir (berarti perintah router gagal/timeout)
            $hasOverdue = $customer->invoices()->overdue()->exists();
            if ($customer->status === CustomerStatus::Isolated && ! $hasOverdue) {
                throw new RuntimeException("Buka isolir pelanggan {$customer->code} gagal; akan dicoba ulang.");
            }
        }
    }
}
