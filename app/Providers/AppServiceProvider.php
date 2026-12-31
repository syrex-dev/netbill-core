<?php

namespace App\Providers;

use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Http\Responses\LoginResponse;
use App\Policies\RolePolicy;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use App\Services\WhatsApp\WahaWhatsAppGateway;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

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
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        // Gunakan dropdown custom Filament modern di seluruh form dan filter tabel
        Select::configureUsing(fn (Select $select): Select => $select->native(false));
        SelectFilter::configureUsing(fn (SelectFilter $filter): SelectFilter => $filter->native(false));
    }
}
