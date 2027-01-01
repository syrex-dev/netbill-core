<?php

namespace App\Console\Commands;

use App\Services\Monitoring\IncidentCorrelationService;
use Illuminate\Console\Command;

class MonitoringWatchdogCommand extends Command
{
    protected $signature = 'monitoring:watchdog';

    protected $description = 'Periksa kesehatan scheduler monitoring (anti silent-stop) dan ping dead-man-switch eksternal.';

    public function handle(IncidentCorrelationService $incidents): int
    {
        $result = $incidents->runWatchdog();
        $staleCount = count($result['stale_checks']);

        $this->info("Watchdog selesai - check terhenti: {$staleCount}, ping eksternal: ".($result['pinged_external'] ? 'OK' : 'skip/gagal'));

        return self::SUCCESS;
    }
}
