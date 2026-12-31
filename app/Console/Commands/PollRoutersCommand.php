<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikroTik\RouterMonitoringService;
use Illuminate\Console\Command;

class PollRoutersCommand extends Command
{
    protected $signature = 'mikrotik:poll {--prune : Hapus sampel trafik lebih dari 30 hari}';

    protected $description = 'Ambil snapshot status online/offline, trafik interface, dan peringatan router MikroTik.';

    public function handle(RouterMonitoringService $service): int
    {
        $routers = Router::query()->where('is_active', true)->orderBy('id')->get();
        if ($routers->isEmpty()) {
            $this->info('Tidak ada router aktif.');

            return self::SUCCESS;
        }

        foreach ($routers as $router) {
            $res = $service->pollRouter($router);
            $status = $res['success'] ? 'OK' : 'OFFLINE';
            $this->line("[{$status}] {$router->name}: {$res['message']}");
        }

        if ($this->option('prune')) {
            $pruned = $service->pruneOldSamples(30);
            $this->info("Sampel trafik lama dibersihkan: {$pruned} baris.");
        }

        return self::SUCCESS;
    }
}
