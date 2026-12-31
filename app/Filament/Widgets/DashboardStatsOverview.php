<?php

namespace App\Filament\Widgets;

use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Setting;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $customerCounts = Customer::query()
            ->visibleTo($user)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $activeCount = (int) ($customerCounts[CustomerStatus::Active->value] ?? 0);
        $isolatedCount = (int) ($customerCounts[CustomerStatus::Isolated->value] ?? 0);
        $stoppedCount = (int) ($customerCounts[CustomerStatus::Stopped->value] ?? 0);

        $stats = [
            Stat::make('Pelanggan Aktif', number_format($activeCount, 0, ',', '.'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->url(route('filament.admin.resources.customers.index')),
            Stat::make('Pelanggan Isolir', number_format($isolatedCount, 0, ',', '.'))
                ->icon(Heroicon::OutlinedShieldExclamation)
                ->color('warning')
                ->url(route('filament.admin.resources.customers.index')),
            Stat::make('Pelanggan Berhenti', number_format($stoppedCount, 0, ',', '.'))
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->url(route('filament.admin.resources.customers.index')),
        ];

        if ($user->can('reports.finance') && ! $user->hasAnyRole([\App\Enums\UserRole::Owner->value, \App\Enums\UserRole::Admin->value])) {
            $monthIncome = (int) Payment::query()
                ->whereNull('voided_at')
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount');

            $stats[] = Stat::make('Pemasukan Bulan Ini', Money::formatRupiah($monthIncome))
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->url(route('filament.admin.resources.payments.index'));
        }

        if ($user->can('invoices.view')) {
            $overdueInvoices = Invoice::query()
                ->visibleTo($user)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                ->whereDate('due_date', '<', today())
                ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as total_due, COUNT(*) as cnt')
                ->first();

            $dueTodayCount = Invoice::query()
                ->visibleTo($user)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                ->whereDate('due_date', today())
                ->count();

            $stats[] = Stat::make('Total Tunggakan', Money::formatRupiah($overdueInvoices->total_due ?? 0))
                ->description("{$overdueInvoices->cnt} tagihan melewati jatuh tempo")
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger')
                ->url(route('filament.admin.resources.invoices.index'));

            $stats[] = Stat::make('Jatuh Tempo Hari Ini', number_format($dueTodayCount, 0, ',', '.'))
                ->description('Tagihan belum lunas hari ini')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('warning')
                ->url(route('filament.admin.resources.invoices.index'));
        }

        if ($user->can('whatsapp.send') || $user->can('whatsapp.manage')) {
            // Cache status WA singkat agar dashboard selalu responsif <2 detik
            $waConnected = Cache::remember('dashboard.wa_status', 30, function (): bool {
                try {
                    return app(WhatsAppGateway::class)->getStatus()['connected'] ?? false;
                } catch (\Throwable) {
                    return false;
                }
            });

            $stats[] = Stat::make('Status WhatsApp', $waConnected ? 'Terhubung' : 'Terputus')
                ->description('Driver: '.strtoupper((string) config('services.waha.driver', 'waha')))
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color($waConnected ? 'success' : 'gray')
                ->url(\App\Filament\Pages\WhatsAppConnection::getUrl());
        }

        if ($user->can('routers.manage')) {
            $simulationMode = (bool) Setting::getValue('mikrotik.simulation_mode', true);
            $routerCount = Router::query()->where('is_active', true)->count();
            $routerOnline = Router::query()->where('is_active', true)->where('last_status', 'online')->count();

            $stats[] = Stat::make(
                'Status Router MikroTik',
                $simulationMode ? 'Mode Simulasi' : "{$routerOnline}/{$routerCount} Online"
            )
                ->description($simulationMode ? 'Aman: tidak mengubah router asli' : "{$routerCount} router aktif terdaftar")
                ->icon(Heroicon::OutlinedServerStack)
                ->color($simulationMode ? 'info' : ($routerOnline > 0 ? 'success' : 'gray'))
                ->url(\App\Filament\Pages\RouterMonitoringPage::getUrl());
        }

        return $stats;
    }
}
