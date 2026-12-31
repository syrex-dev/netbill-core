<?php

namespace App\Jobs;

use App\Enums\ImportBatchStatus;
use App\Models\ImportBatch;
use App\Services\Imports\CustomerImportProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessCustomerImportJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(
        public int $importBatchId,
    ) {}

    public function handle(CustomerImportProcessor $processor): void
    {
        $batch = ImportBatch::query()->find($this->importBatchId);
        if (! $batch) {
            return;
        }

        $processor->process($batch);
    }

    public function failed(?Throwable $exception): void
    {
        ImportBatch::query()
            ->whereKey($this->importBatchId)
            ->update([
                'status' => ImportBatchStatus::Failed,
                'summary' => [
                    'fatal_error' => $exception?->getMessage() ?? 'Terjadi kesalahan saat memproses impor.',
                ],
                'finished_at' => now(),
            ]);
    }
}
