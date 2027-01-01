<?php

namespace App\Providers\Filament;

use App\Http\Middleware\RedirectFieldStaffFromDashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(config('app.name', 'TantriCell'))
            ->login()
            ->profile(\App\Filament\Pages\Auth\EditProfile::class, isSimple: false)
            ->defaultAvatarProvider(\App\Filament\AvatarProviders\LocalAvatarProvider::class)
            ->darkMode(true)
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('16.5rem')
            ->collapsedSidebarWidth('4.5rem')
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    '<link rel="stylesheet" href="'.asset('css/tantricell-ui.css').'?v=40" />'
                    .'<link rel="stylesheet" href="'.asset('css/tantricell-select.css').'?v=3" />'
                    .'<link rel="stylesheet" href="'.asset('css/tantricell-auth.css').'?v=3" />'
                ),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => view('filament.components.topbar-notifications')->render(),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): HtmlString => new HtmlString(
                    '<a href="/admin" class="tc-mobile-brand" aria-label="Beranda '.e(config('app.name', 'TantriCell')).'">'
                    .'<span class="tc-mobile-brand-mark">TC</span>'
                    .'<span class="tc-mobile-brand-name">'.e(config('app.name', 'TantriCell')).'</span>'
                    .'</a>'
                ),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => view('filament.auth.login-badge')->render(),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => view('filament.auth.login-footer-links')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_END,
                fn (): string => '<div class="tc-auth-copy-outside">&copy; '.date('Y').' '.e(config('app.name', 'TantriCell')).'</div>',
                scopes: \Filament\Auth\Pages\Login::class,
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString(
                    view('filament.components.mobile-bottom-bar')->render()
                    .'<script src="'.asset('js/tantricell-select.js').'?v=4" defer></script>'
                    .'<script src="'.asset('js/tantricell-mobile-tables.js').'?v=3" defer></script>'
                    .'<script src="'.asset('js/tantricell-clipboard.js').'?v=1" defer></script>'
                ),
            )
            ->userMenuItems([
                MenuItem::make()
                    ->label('Form Daftar Baru')
                    ->url('/daftar', shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedUserPlus),
                MenuItem::make()
                    ->label('Portal Pelanggan')
                    ->url('/portal', shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedGlobeAlt),
            ])
            ->colors([
                'primary' => Color::Sky,
            ])
            ->navigationGroups([
                NavigationGroup::make('Pelanggan')
                    ->icon(Heroicon::OutlinedUsers),
                NavigationGroup::make('Tagihan & Pembayaran')
                    ->icon(Heroicon::OutlinedBanknotes),
                NavigationGroup::make('WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight),
                NavigationGroup::make('Operasional')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver),
                NavigationGroup::make('Hotspot & Voucher')
                    ->icon(Heroicon::OutlinedTicket)
                    ->collapsed(),
                NavigationGroup::make('Keuangan & Laporan')
                    ->icon(Heroicon::OutlinedChartBar),
                NavigationGroup::make('Master Data')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->collapsed(),
                NavigationGroup::make('Pengaturan')
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                \App\Filament\Widgets\OwnerExecutiveSummaryWidget::class,
                \App\Filament\Widgets\DashboardStatsOverview::class,
                \App\Filament\Widgets\MonthlyIncomeChart::class,
                \App\Filament\Widgets\OwnerActionCenterWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RedirectFieldStaffFromDashboard::class,
            ]);
    }
}
