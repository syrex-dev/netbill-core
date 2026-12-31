<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\User;
use Filament\Widgets\Widget;

class OwnerActionCenterWidget extends Widget
{
    protected string $view = 'filament.widgets.owner-action-center';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $pendingConfirmations = PaymentConfirmation::query()
            ->with('customer')
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $collectors = User::query()
            ->role(UserRole::Collector->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $monthCashByUser = Payment::query()
            ->whereNull('voided_at')
            ->where('method', PaymentMethod::Cash->value)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('received_by, COALESCE(SUM(amount), 0) as total, COUNT(*) as cnt')
            ->groupBy('received_by')
            ->get()
            ->keyBy('received_by');

        $todayCashByUser = Payment::query()
            ->whereNull('voided_at')
            ->where('method', PaymentMethod::Cash->value)
            ->whereDate('paid_at', today())
            ->selectRaw('received_by, COALESCE(SUM(amount), 0) as total, COUNT(*) as cnt')
            ->groupBy('received_by')
            ->get()
            ->keyBy('received_by');

        $collectorRows = $collectors->map(function (User $c) use ($monthCashByUser, $todayCashByUser): array {
            $m = $monthCashByUser->get($c->id);
            $t = $todayCashByUser->get($c->id);

            return [
                'name' => $c->name,
                'month_total' => (int) ($m->total ?? 0),
                'month_count' => (int) ($m->cnt ?? 0),
                'today_total' => (int) ($t->total ?? 0),
                'today_count' => (int) ($t->cnt ?? 0),
            ];
        })->sortByDesc('month_total')->take(5)->values();

        $topDebtors = Customer::query()
            ->with([
                'area',
                'invoices' => fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value]),
            ])
            ->whereHas('invoices', fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value]))
            ->get()
            ->map(function (Customer $c): array {
                $totalDue = (int) $c->invoices->sum(fn ($i) => $i->remaining_amount);

                return [
                    'id' => $c->id,
                    'code' => $c->code,
                    'name' => $c->name,
                    'area' => $c->area?->name ?? '-',
                    'status' => $c->status->label(),
                    'is_isolated' => $c->status->value === 'isolated',
                    'total_due' => $totalDue,
                    'inv_count' => $c->invoices->count(),
                ];
            })
            ->sortByDesc('total_due')
            ->take(5)
            ->values();

        return [
            'pendingConfirmations' => $pendingConfirmations,
            'collectorRows' => $collectorRows,
            'topDebtors' => $topDebtors,
            'monthLabel' => now()->translatedFormat('M Y'),
        ];
    }
}
