<?php

namespace App\Console\Commands;

use App\Services\MikroTik\IsolationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class AutoIsolateCustomersCommand extends Command
{
    protected $signature = 'mikrotik:auto-isolate {--date= : Tanggal acuan (YYYY-MM-DD)}';

    protected $description = 'Isolir otomatis pelanggan yang tagihannya menunggak melebihi batas hari toleransi';

    public function handle(IsolationService $service): int
    {
        $asOf = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date')) : null;
        $result = $service->autoIsolateOverdue($asOf);

        $this->info("Selesai: {$result['isolated']} pelanggan diisolir, {$result['simulated']} disimulasikan, {$result['skipped']} dilewati.");

        return self::SUCCESS;
    }
}
