<?php

namespace App\Providers;

use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use App\Services\WhatsApp\WahaWhatsAppGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WhatsAppGateway::class, function () {
            $driver = strtolower((string) config('services.waha.driver', 'waha'));

            return $driver === 'fake'
                ? new FakeWhatsAppGateway
                : new WahaWhatsAppGateway;
        });

        $this->app->singleton(RouterGateway::class, fn (): RouterGateway => new MikroTikRouterGateway);
    }

    public function boot(): void
    {
        //
    }
}
