<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikroTik\RouterMonitoringService;
use Illuminate\Console\Command;

class CheckRouterAlertsCommand extends Command
{
    protected $signature = 'mikrotik:check-alerts';

    protected $description = 'Pengecekan ringan tiap 1 menit: status router online/offline dan Netwatch AP/ODP dengan cooldown WA/Telegram.';

    public function handle(RouterMonitoringService $service): int
    {
        $routers = Router::query()->where('is_active', true)->orderBy('id')->get();
        if ($routers->isEmpty()) {
            $this->info('Tidak ada router aktif.');

            return self::SUCCESS;
        }

        foreach ($routers as $router) {
            $res = $service->checkRouterAndNetwatch($router);
            $tag = $res['success'] ? 'OK' : 'OFFLINE';
            $this->line("[{$tag}] {$router->name}: {$res['message']}");
        }

        return self::SUCCESS;
    }
}
