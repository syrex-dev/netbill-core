<?php

namespace App\Providers;

use App\Contracts\OltGateway;
use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Http\Responses\LoginResponse;
use App\Models\Setting;
use App\Policies\RolePolicy;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\Olt\FakeOltGateway;
use App\Services\Olt\HsgqSnmpGateway;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use App\Services\WhatsApp\WahaWhatsAppGateway;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Forms\Components\Select;
use Filament\Support\Facades\FilamentIcon;
use Filament\Tables\Filters\SelectFilter;
use Filament\View\PanelsIconAlias;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;
use Throwable;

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
        $this->app->bind(OltGateway::class, function (): OltGateway {
            try {
                $sim = (bool) Setting::getValue('mikrotik.simulation_mode', (bool) env('MIKROTIK_SIMULATION_MODE', true));
            } catch (Throwable) {
                $sim = (bool) env('MIKROTIK_SIMULATION_MODE', true);
            }

            return $sim ? new FakeOltGateway : new HsgqSnmpGateway;
        });
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        // Gunakan dropdown custom Filament modern di seluruh form dan filter tabel
        Select::configureUsing(fn (Select $select): Select => $select->native(false));
        SelectFilter::configureUsing(fn (SelectFilter $filter): SelectFilter => $filter->native(false));

        // Ganti icon ciutkan/bentangkan sidebar (< / >) menjadi icon panel sidebar agar tidak dikira tombol Back
        $panelLeftCloseSvg = new HtmlString(
            '<svg class="fi-icon fi-size-lg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            .'<rect width="18" height="18" x="3" y="3" rx="3"/>'
            .'<path d="M9 3v18"/>'
            .'<path d="m15.5 14.5-2.5-2.5 2.5-2.5"/>'
            .'</svg>'
        );
        $panelLeftOpenSvg = new HtmlString(
            '<svg class="fi-icon fi-size-lg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            .'<rect width="18" height="18" x="3" y="3" rx="3"/>'
            .'<path d="M9 3v18"/>'
            .'<path d="m13 9.5 2.5 2.5-2.5 2.5"/>'
            .'</svg>'
        );

        FilamentIcon::register([
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => $panelLeftCloseSvg,
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL => $panelLeftOpenSvg,
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => $panelLeftOpenSvg,
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL => $panelLeftCloseSvg,
        ]);
    }
}
