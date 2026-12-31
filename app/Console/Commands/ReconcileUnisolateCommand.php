<?php

namespace App\Console\Commands;

use App\Enums\CustomerStatus;
use App\Jobs\UnisolateCustomerJob;
use App\Models\Customer;
use Illuminate\Console\Command;

class ReconcileUnisolateCommand extends Command
{
    protected $signature = 'mikrotik:reconcile-unisolate';

    protected $description = 'Antrekan ulang buka isolir untuk pelanggan berstatus Isolir yang seluruh tunggakannya sudah lunas';

    public function handle(): int
    {
        $dispatched = 0;

        Customer::query()
            ->where('status', CustomerStatus::Isolated->value)
            ->whereDoesntHave('invoices', fn ($q) => $q->overdue())
            ->chunkById(200, function ($customers) use (&$dispatched): void {
                foreach ($customers as $customer) {
                    UnisolateCustomerJob::dispatch($customer->id);
                    $dispatched++;
                }
            });

        $this->info("Selesai: {$dispatched} pelanggan diantrekan untuk buka isolir.");

        return self::SUCCESS;
    }
}
