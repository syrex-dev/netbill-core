<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikroTik\RouterMonitoringService;
use Illuminate\Console\Command;

class BackupRoutersCommand extends Command
{
    protected $signature = 'mikrotik:backup';

    protected $description = 'Backup konfigurasi router MikroTik secara terjadwal dan simpan terenkripsi di disk privat.';

    public function handle(RouterMonitoringService $service): int
    {
        $routers = Router::query()->where('is_active', true)->orderBy('id')->get();
        if ($routers->isEmpty()) {
            $this->info('Tidak ada router aktif.');

            return self::SUCCESS;
        }

        foreach ($routers as $router) {
            $backup = $service->backupRouter($router);
            $this->line("[{$backup->status}] {$router->name}: {$backup->filename} ({$backup->size_bytes} B)");
        }

        return self::SUCCESS;
    }
}
