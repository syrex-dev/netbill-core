<?php

namespace App\Console\Commands;

use App\Services\Monitoring\IncidentCorrelationService;
use Illuminate\Console\Command;

class PollOltCommand extends Command
{
    protected $signature = 'olt:poll';

    protected $description = 'Polling status port PON dan redaman optik ONT dari OLT HSGQ EPON (SNMP read-only, nonaktif sampai terdeteksi & terverifikasi).';

    public function handle(IncidentCorrelationService $incidents): int
    {
        $result = $incidents->pollOltIfReady();

        if ($result['skipped']) {
            $this->line($result['message']);

            return self::SUCCESS;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
