<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\VoucherBatch;
use App\Services\Hotspot\HotspotVoucherService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class SyncHotspotVoucherToRouterJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $timeout = 120;

    public function __construct(
        public int $batchId,
        public ?int $actorId = null,
    ) {}

    public function handle(HotspotVoucherService $service): void
    {
        $batch = VoucherBatch::query()->find($this->batchId);
        if (! $batch) {
            return;
        }

        $actor = $this->actorId ? User::query()->find($this->actorId) : null;
        $res = $service->syncBatchToRouter($batch, $actor);

        if ($res['failed'] > 0 && ! str_contains($res['message'], 'BACA SAJA')) {
            throw new RuntimeException($res['message']);
        }
    }
}
