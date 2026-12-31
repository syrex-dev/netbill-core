<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\User;
use App\Services\MikroTik\CustomerRouterSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class SyncCustomerToRouterJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public int $timeout = 60;

    public function __construct(
        public int $customerId,
        public string $action,
        public ?int $actorId = null,
    ) {}

    public function handle(CustomerRouterSyncService $sync): void
    {
        $customer = Customer::query()->find($this->customerId);
        if (! $customer) {
            return;
        }

        $actor = $this->actorId ? User::query()->find($this->actorId) : null;
        $res = $sync->syncCustomer($customer, $this->action, $actor);

        if (! $res['success']) {
            // Jangan retry jika penolakan permanen (read-only / bukan milik aplikasi / tidak ada router)
            if (str_contains($res['message'], 'BACA SAJA') || str_contains($res['message'], 'penanda') || str_contains($res['message'], 'belum memiliki router')) {
                return;
            }

            throw new RuntimeException($res['message']);
        }
    }
}
