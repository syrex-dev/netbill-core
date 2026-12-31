<?php

namespace App\Console\Commands;

use App\Services\Billing\BillingService;
use Illuminate\Console\Command;

class GenerateMonthlyInvoicesCommand extends Command
{
    protected $signature = 'billing:generate-invoices {--date= : Tanggal acuan (YYYY-MM-DD)}';

    protected $description = 'Terbitkan tagihan bulanan otomatis untuk pelanggan yang mendekati tanggal jatuh tempo';

    public function handle(BillingService $billing): int
    {
        $asOf = $this->option('date') ? \Carbon\CarbonImmutable::parse((string) $this->option('date')) : null;
        $result = $billing->generateMonthlyInvoices($asOf);

        $this->info("Selesai ({$result['period_window']}): {$result['created']} tagihan dibuat, {$result['skipped']} dilewati.");

        return self::SUCCESS;
    }
}
