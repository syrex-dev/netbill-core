<?php

namespace App\Filament\Widgets;

use App\Contracts\WhatsAppGateway;
use App\Enums\InvoiceStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\InstallationLead;
use App\Models\Invoice;
use App\Models\PackageChangeRequest;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Ticket;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class OwnerExecutiveSummaryWidget extends Widget
{
    protected string $view = 'filament.widgets.owner-executive-summary';

    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return $user !== null
            && $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $prevStart = now()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = now()->subMonthNoOverflow()->endOfMonth();

        $monthIncome = (int) Payment::query()
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $monthIncomeCount = (int) Payment::query()
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->count();

        $prevMonthIncome = (int) Payment::query()
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$prevStart, $prevEnd])
            ->sum('amount');

        $monthExpense = (int) Expense::query()
            ->whereBetween('spent_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');

        $netProfit = $monthIncome - $monthExpense;

        $outstandingTotal = (int) Invoice::query()
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as total_due')
            ->value('total_due');

        $billingBase = $monthIncome + $outstandingTotal;
        $collectionRate = $billingBase > 0
            ? (int) min(100, round(($monthIncome / $billingBase) * 100))
            : 100;

        $incomeDeltaPercent = $prevMonthIncome > 0
            ? (int) round((($monthIncome - $prevMonthIncome) / $prevMonthIncome) * 100)
            : null;

        $pendingTransfers = (int) PaymentConfirmation::query()
            ->where('status', 'pending')
            ->count();

        $newLeads = (int) InstallationLead::query()
            ->where('status', 'new')
            ->count();

        $pendingPackageChanges = (int) PackageChangeRequest::query()
            ->where('status', 'pending')
            ->count();

        $activeTickets = (int) Ticket::query()
            ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
            ->count();

        $waConnected = Cache::remember('dashboard.wa_status', 30, function (): bool {
            try {
                return app(WhatsAppGateway::class)->getStatus()['connected'] ?? false;
            } catch (\Throwable) {
                return false;
            }
        });

        $simulationMode = (bool) Setting::getValue('mikrotik.simulation_mode', true);
        $routerCount = Router::query()->where('is_active', true)->count();
        $routerOnline = Router::query()->where('is_active', true)->where('last_status', 'online')->count();

        $mobileNavGroups = $this->buildMobileNavGroups(
            pendingTransfers: $pendingTransfers,
            activeTickets: $activeTickets,
            newLeads: $newLeads,
            pendingPackageChanges: $pendingPackageChanges,
        );

        return [
            'userName' => $user?->name ?? 'Pemilik',
            'firstName' => trim(explode(' ', trim((string) ($user?->name ?? 'Pemilik')))[0] ?: 'Pemilik'),
            'roleLabel' => $user?->hasRole(UserRole::Owner->value) ? 'Owner' : 'Admin',
            'monthLabel' => now()->translatedFormat('F Y'),
            'prevMonthLabel' => $prevStart->translatedFormat('M Y'),
            'monthIncome' => $monthIncome,
            'monthIncomeCount' => $monthIncomeCount,
            'prevMonthIncome' => $prevMonthIncome,
            'incomeDeltaPercent' => $incomeDeltaPercent,
            'monthExpense' => $monthExpense,
            'netProfit' => $netProfit,
            'outstandingTotal' => $outstandingTotal,
            'collectionRate' => $collectionRate,
            'pendingTransfers' => $pendingTransfers,
            'newLeads' => $newLeads,
            'pendingPackageChanges' => $pendingPackageChanges,
            'activeTickets' => $activeTickets,
            'waConnected' => $waConnected,
            'simulationMode' => $simulationMode,
            'routerCount' => $routerCount,
            'routerOnline' => $routerOnline,
            'canReports' => $user?->can('reports.finance') ?? false,
            'canSettings' => $user?->can('settings.manage') ?? false,
            'canRouters' => $user?->can('routers.manage') ?? false,
            'mobileNavGroups' => $mobileNavGroups,
        ];
    }

    /**
     * Susun menu mobile berbasis grup sidebar Filament aktif (otomatis mengikuti RBAC dinamis).
     *
     * @return array<int, array{key: string, label: string, short_label: string, tone: string, badge: int, items: array<int, array{label: string, url: string, badge: ?string}>}>
     */
    protected function buildMobileNavGroups(
        int $pendingTransfers,
        int $activeTickets,
        int $newLeads,
        int $pendingPackageChanges,
    ): array {
        $panel = filament()->getCurrentPanel();
        if (! $panel) {
            return [];
        }

        $shortLabels = [
            'Tagihan & Pembayaran' => 'Tagihan',
            'Hotspot & Voucher' => 'Hotspot',
            'Keuangan & Laporan' => 'Keuangan',
            'Master Data' => 'Master',
        ];
        $toneMap = [
            'Pelanggan' => 'blue',
            'Tagihan & Pembayaran' => 'teal',
            'WhatsApp' => 'green',
            'Operasional' => 'amber',
            'Hotspot & Voucher' => 'indigo',
            'Keuangan & Laporan' => 'sky',
            'Master Data' => 'slate',
            'Pengaturan' => 'rose',
        ];

        $subTones = ['blue', 'teal', 'amber', 'indigo', 'green', 'sky', 'rose', 'slate'];

        $groups = [];
        foreach ($panel->getNavigation() as $group) {
            $groupLabel = trim((string) ($group->getLabel() ?? ''));
            if ($groupLabel === '') {
                continue;
            }

            $groupIcon = $group->getIcon();
            $groupIconHtml = $groupIcon ? (\Filament\Support\generate_icon_html($groupIcon)?->toHtml() ?? '') : '';

            $items = [];
            $itemIdx = 0;
            foreach ($group->getItems() as $item) {
                $url = $item->getUrl();
                if (! $url) {
                    continue;
                }
                $itemBadge = $item->getBadge();
                $badgeText = $itemBadge !== null && $itemBadge !== '' ? (string) $itemBadge : null;

                // Pastikan badge submenu selalu sinkron dengan angka real pada tile grup
                if ($badgeText === null) {
                    $path = (string) (parse_url((string) $url, PHP_URL_PATH) ?? '');
                    $liveBadge = match (true) {
                        str_ends_with($path, '/tickets') => $activeTickets,
                        str_ends_with($path, '/payment-confirmations') => $pendingTransfers,
                        str_ends_with($path, '/installation-leads') => $newLeads,
                        str_ends_with($path, '/package-change-requests') => $pendingPackageChanges,
                        default => 0,
                    };
                    if ($liveBadge > 0) {
                        $badgeText = $liveBadge > 99 ? '99+' : (string) $liveBadge;
                    }
                }

                $itemIcon = $item->getIcon() ?? $groupIcon;
                $itemIconHtml = '';
                if ($itemIcon) {
                    try {
                        $itemIconHtml = \Filament\Support\generate_icon_html($itemIcon)?->toHtml() ?? '';
                    } catch (\Throwable) {
                        $itemIconHtml = '';
                    }
                }
                if ($itemIconHtml === '') {
                    $itemIconHtml = $groupIconHtml;
                }

                $items[] = [
                    'label' => (string) $item->getLabel(),
                    'url' => (string) $url,
                    'badge' => $badgeText,
                    'icon_html' => $itemIconHtml,
                    'tone' => $subTones[$itemIdx % count($subTones)],
                ];
                $itemIdx++;
            }

            if ($items === []) {
                continue;
            }

            $groupBadge = match ($groupLabel) {
                'Pelanggan' => $newLeads + $pendingPackageChanges,
                'Tagihan & Pembayaran' => $pendingTransfers,
                'Operasional' => $activeTickets,
                default => 0,
            };

            $groups[] = [
                'key' => \Illuminate\Support\Str::slug($groupLabel),
                'label' => $groupLabel,
                'short_label' => $shortLabels[$groupLabel] ?? $groupLabel,
                'tone' => $toneMap[$groupLabel] ?? 'slate',
                'icon_html' => $groupIconHtml,
                'badge' => $groupBadge,
                'items' => $items,
            ];
        }

        return $groups;
    }
}
