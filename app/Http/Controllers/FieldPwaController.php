<?php

namespace App\Http\Controllers;

use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\Billing\CollectorDepositService;
use App\Services\Billing\PaymentService;
use App\Support\Money;
use App\Support\PaymentChannels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class FieldPwaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $isAdminOrOwner = $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]);
        $canSeeTickets = $isAdminOrOwner || $user->hasAnyRole(['technician', UserRole::Technician->value]) || $user->can('tickets.manage');
        $canSeeBilling = $isAdminOrOwner
            || $user->hasAnyRole(['collector', UserRole::Collector->value])
            || $user->can('invoices.view')
            || $user->can('payments.record_cash');
        $isCollectorRole = $user->hasRole(UserRole::Collector->value);

        $tickets = $canSeeTickets
            ? Ticket::query()
                ->with(['customer.area', 'odp', 'router'])
                ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
                ->when(
                    ! $isAdminOrOwner,
                    fn ($q) => $q->where(fn ($qq) => $qq->where('technician_id', $user->id)->orWhereNull('technician_id'))
                )
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END DESC")
                ->orderBy('created_at')
                ->limit(40)
                ->get()
            : collect();

        $installs = $canSeeTickets
            ? InstallationLead::query()
                ->with(['area', 'package'])
                ->where('status', 'scheduled')
                ->when(
                    ! $isAdminOrOwner,
                    fn ($q) => $q->where(fn ($qq) => $qq->where('technician_id', $user->id)->orWhereNull('technician_id'))
                )
                ->orderBy('scheduled_at')
                ->limit(40)
                ->get()
            : collect();

        $billQuery = trim((string) $request->query('bill_q', ''));
        $billEws = trim((string) $request->query('bill_ews', 'all'));
        $billDueDay = (string) $request->query('bill_due_day', '');
        $billSort = (string) $request->query('bill_sort', 'urgent');
        $custQuery = trim((string) $request->query('cust_q', ''));
        $custFilter = trim((string) $request->query('cust_filter', 'all'));
        $perPage = 25;

        // Hitung EWS & total akurat langsung dari SEMUA pelanggan (tanpa batas 80/120)
        $graceDays = max(0, (int) Setting::getValue('billing.isolation_grace_days', 7));
        $businessName = (string) Setting::getValue('business.name', 'TantriCell');
        $todayCarbon = now()->startOfDay();
        $todayStr = $todayCarbon->toDateString();
        $criticalCutoffStr = $todayCarbon->copy()->subDays($graceDays)->toDateString();
        $soonEndStr = $todayCarbon->copy()->addDays(3)->toDateString();

        $totalDue = 0;
        $overdueCount = 0;
        $isolatedCount = 0;
        $unpaidTotalCount = 0;
        $dueDayCounts = [];
        $ewsCounts = [
            'critical' => 0,
            'warning' => 0,
            'today' => 0,
            'soon' => 0,
            'normal' => 0,
        ];
        $customerCounts = [
            'all' => 0,
            'active' => 0,
            'isolated' => 0,
            'unpaid' => 0,
        ];

        $openStatuses = [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value];
        $billingItems = [];
        $highlightItems = [];
        $allMyCustomers = collect();
        $unpaidCustomers = collect();
        $customerPaginator = null;
        $billingPaginator = null;
        $mappedCustomers = collect();

        $applySearchFilter = static function ($query, string $term): void {
            if ($term === '') {
                return;
            }
            $like = '%'.mb_strtolower($term).'%';
            $query->where(function ($sub) use ($like): void {
                $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(address, \'\')) LIKE ?', [$like])
                    ->orWhereHas('area', fn ($aq) => $aq->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        };

        $formatBillingItem = function (Customer $cust) use ($graceDays, $businessName, $todayCarbon): array {
            $openInvs = $cust->invoices->sortBy('due_date')->values();
            $oldestInv = $openInvs->first();
            $dueAmount = (int) $openInvs->sum(fn ($i) => $i->remaining_amount);
            $isIso = $cust->status === CustomerStatus::Isolated;
            $dueDay = (int) $cust->due_day;

            $diffDays = $oldestInv && $oldestInv->due_date
                ? (int) $todayCarbon->diffInDays($oldestInv->due_date->copy()->startOfDay(), false)
                : 99;

            if ($isIso || $diffDays <= -$graceDays) {
                $ewsLevel = 'critical';
                $ewsScore = 400 + abs($diffDays);
                $ewsLabel = $isIso
                    ? ($diffDays < 0 ? 'Isolir · telat '.abs($diffDays).' hr' : 'Isolir')
                    : 'Kritis · telat '.abs($diffDays).' hr';
                $ewsPillClass = 'st-danger';
                $waMessage = "Halo {$cust->name}, kami dari {$businessName}. Mengingatkan tagihan internet ({$cust->code}) sebesar ".Money::formatRupiah($dueAmount).' telah melewati batas jatuh tempo'
                    .($isIso ? ' dan layanan sedang terisolir.' : ' dan rawan terisolir.')
                    .' Mohon segera konfirmasi pembayaran agar layanan aktif kembali. Terima kasih.';
            } elseif ($diffDays < 0) {
                $lateDays = abs($diffDays);
                $daysToIso = max(0, $graceDays - $lateDays);
                $ewsLevel = 'warning';
                $ewsScore = 300 + $lateDays;
                $ewsLabel = "Telat {$lateDays} hr · sisa {$daysToIso} hr isolir";
                $ewsPillClass = 'st-warn';
                $waMessage = "Halo {$cust->name}, pengingat dari {$businessName}. Tagihan internet ({$cust->code}) sebesar ".Money::formatRupiah($dueAmount)." sudah lewat {$lateDays} hari dari jatuh tempo. Mohon dibayarkan sebelum {$daysToIso} hari lagi agar layanan tidak terisolir. Terima kasih.";
            } elseif ($diffDays === 0) {
                $ewsLevel = 'today';
                $ewsScore = 200;
                $ewsLabel = 'Jatuh tempo hari ini';
                $ewsPillClass = 'st-warn';
                $waMessage = "Halo {$cust->name}, pengingat dari {$businessName}. Tagihan internet ({$cust->code}) sebesar ".Money::formatRupiah($dueAmount).' jatuh tempo hari ini. Pembayaran bisa lewat kolektor atau transfer resmi. Terima kasih.';
            } elseif ($diffDays <= 3) {
                $ewsLevel = 'soon';
                $ewsScore = 100 + (3 - $diffDays);
                $ewsLabel = "H-{$diffDays} · Segera JT";
                $ewsPillClass = 'st-info';
                $waMessage = "Halo {$cust->name}, pengingat awal dari {$businessName}. Tagihan internet ({$cust->code}) sebesar ".Money::formatRupiah($dueAmount)." akan jatuh tempo dalam {$diffDays} hari ({$oldestInv?->due_date?->translatedFormat('d M Y')}). Terima kasih.";
            } else {
                $ewsLevel = 'normal';
                $ewsScore = 0;
                $ewsLabel = $oldestInv?->due_date ? 'JT '.$oldestInv->due_date->translatedFormat('d M') : "Tgl {$dueDay}";
                $ewsPillClass = 'st-ok';
                $waMessage = "Halo {$cust->name}, informasi tagihan {$businessName} ({$cust->code}) sebesar ".Money::formatRupiah($dueAmount).($oldestInv?->due_date ? ' dengan jatuh tempo '.$oldestInv->due_date->translatedFormat('d M Y') : '').'. Terima kasih.';
            }

            return [
                'customer' => $cust,
                'due_amount' => $dueAmount,
                'due_day' => $dueDay,
                'due_date_label' => $oldestInv?->due_date?->translatedFormat('d M Y') ?? "Tgl {$dueDay}",
                'period_label' => $oldestInv?->period ?? '-',
                'invoice_count' => $openInvs->count(),
                'ews_level' => $ewsLevel,
                'ews_score' => $ewsScore,
                'ews_label' => $ewsLabel,
                'ews_pill_class' => $ewsPillClass,
                'wa_url' => 'https://wa.me/'.$cust->phone.'?text='.rawurlencode($waMessage),
                'search_key' => mb_strtolower($cust->name.' '.$cust->code.' '.$cust->address.' '.($cust->area?->name ?? '').' '.$cust->due_day),
            ];
        };

        if ($canSeeBilling) {
            $baseVisibleCustomers = Customer::query()
                ->visibleTo($user)
                ->where('status', '!=', CustomerStatus::Stopped->value);

            $customerCounts = [
                'all' => (clone $baseVisibleCustomers)->count(),
                'active' => (clone $baseVisibleCustomers)->where('status', CustomerStatus::Active->value)->count(),
                'isolated' => (clone $baseVisibleCustomers)->where('status', CustomerStatus::Isolated->value)->count(),
                'unpaid' => (clone $baseVisibleCustomers)->whereHas('invoices', fn ($q) => $q->whereIn('status', $openStatuses))->count(),
            ];

            $unpaidBase = Customer::query()
                ->visibleTo($user)
                ->whereHas('invoices', fn ($q) => $q->whereIn('status', $openStatuses));

            $unpaidTotalCount = (clone $unpaidBase)->count();
            $isolatedCount = (clone $unpaidBase)->where('status', CustomerStatus::Isolated->value)->count();
            $overdueCount = (clone $unpaidBase)
                ->whereHas('invoices', fn ($q) => $q->whereIn('status', $openStatuses)->whereDate('due_date', '<', $todayStr))
                ->count();

            $totalDue = (int) \App\Models\Invoice::query()
                ->whereIn('status', $openStatuses)
                ->whereHas('customer', fn ($q) => $q->visibleTo($user))
                ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as agg_due')
                ->value('agg_due');

            // Agregasi due_day dari seluruh penunggak
            $dueDayRows = (clone $unpaidBase)
                ->selectRaw('due_day, COUNT(*) as cnt')
                ->groupBy('due_day')
                ->orderBy('due_day')
                ->get();
            foreach ($dueDayRows as $row) {
                $dueDayCounts[(int) $row->due_day] = (int) $row->cnt;
            }

            // Agregasi EWS akurat dari seluruh penunggak (ringan: hanya id, status, dan min(due_date))
            $ewsRows = (clone $unpaidBase)
                ->select(['customers.id', 'customers.status'])
                ->selectSub(
                    \App\Models\Invoice::query()
                        ->selectRaw('MIN(due_date)')
                        ->whereColumn('invoices.customer_id', 'customers.id')
                        ->whereIn('invoices.status', $openStatuses),
                    'oldest_due_date'
                )
                ->get();

            $ewsBuckets = [
                'critical' => [],
                'warning' => [],
                'today' => [],
                'soon' => [],
                'normal' => [],
            ];
            foreach ($ewsRows as $row) {
                $isIso = $row->status === CustomerStatus::Isolated || $row->status === CustomerStatus::Isolated->value;
                $oldestDue = $row->oldest_due_date ? substr((string) $row->oldest_due_date, 0, 10) : null;
                if ($isIso || ($oldestDue !== null && $oldestDue <= $criticalCutoffStr)) {
                    $lvl = 'critical';
                } elseif ($oldestDue !== null && $oldestDue < $todayStr) {
                    $lvl = 'warning';
                } elseif ($oldestDue !== null && $oldestDue === $todayStr) {
                    $lvl = 'today';
                } elseif ($oldestDue !== null && $oldestDue <= $soonEndStr) {
                    $lvl = 'soon';
                } else {
                    $lvl = 'normal';
                }
                $ewsCounts[$lvl]++;
                $ewsBuckets[$lvl][] = (int) $row->id;
            }

            // Paginasi & filter server untuk tab Tagihan
            $billingQuery = (clone $unpaidBase)
                ->with(['area', 'package', 'invoices' => fn ($q) => $q->whereIn('status', $openStatuses)])
                ->select('customers.*')
                ->selectSub(
                    \App\Models\Invoice::query()
                        ->selectRaw('MIN(due_date)')
                        ->whereColumn('invoices.customer_id', 'customers.id')
                        ->whereIn('invoices.status', $openStatuses),
                    'oldest_due_date'
                )
                ->selectSub(
                    \App\Models\Invoice::query()
                        ->selectRaw('COALESCE(SUM(total - paid_amount), 0)')
                        ->whereColumn('invoices.customer_id', 'customers.id')
                        ->whereIn('invoices.status', $openStatuses),
                    'open_due_sum'
                );

            $applySearchFilter($billingQuery, $billQuery);

            if (in_array($billEws, ['critical', 'warning', 'today', 'soon', 'normal'], true)) {
                $ids = $ewsBuckets[$billEws];
                $billingQuery->whereIn('customers.id', $ids !== [] ? $ids : [-1]);
            }

            if ($billDueDay !== '' && ctype_digit($billDueDay)) {
                $billingQuery->where('customers.due_day', (int) $billDueDay);
            }

            if ($billSort === 'amount') {
                $billingQuery->orderByDesc('open_due_sum')->orderBy('customers.name');
            } elseif ($billSort === 'name') {
                $billingQuery->orderBy('customers.name');
            } else {
                $billingQuery->orderByRaw("CASE WHEN customers.status = 'isolated' THEN 0 ELSE 1 END")
                    ->orderByRaw('oldest_due_date ASC NULLS LAST')
                    ->orderByDesc('open_due_sum');
            }

            $billingPaginator = $billingQuery->paginate($perPage, ['*'], 'bill_page')->withQueryString();
            $unpaidCustomers = $billingPaginator->getCollection();
            $billingItems = $unpaidCustomers->map($formatBillingItem)->values()->all();

            // Sorotan 3 tagihan paling mendesak dari seluruh data (tidak dibatasi halaman/pencarian)
            $highlightQuery = (clone $unpaidBase)
                ->with(['area', 'package', 'invoices' => fn ($q) => $q->whereIn('status', $openStatuses)])
                ->select('customers.*')
                ->selectSub(
                    \App\Models\Invoice::query()
                        ->selectRaw('MIN(due_date)')
                        ->whereColumn('invoices.customer_id', 'customers.id')
                        ->whereIn('invoices.status', $openStatuses),
                    'oldest_due_date'
                )
                ->orderByRaw("CASE WHEN customers.status = 'isolated' THEN 0 ELSE 1 END")
                ->orderByRaw('oldest_due_date ASC NULLS LAST')
                ->limit(3)
                ->get();
            $highlightItems = $highlightQuery->map($formatBillingItem)->values()->all();

            // Paginasi & filter server untuk tab Pelanggan
            $custListQuery = (clone $baseVisibleCustomers)
                ->with(['area', 'package', 'invoices' => fn ($q) => $q->whereIn('status', $openStatuses)]);

            $applySearchFilter($custListQuery, $custQuery);

            if ($custFilter === 'active') {
                $custListQuery->where('status', CustomerStatus::Active->value);
            } elseif ($custFilter === 'isolated') {
                $custListQuery->where('status', CustomerStatus::Isolated->value);
            } elseif ($custFilter === 'unpaid') {
                $custListQuery->whereHas('invoices', fn ($q) => $q->whereIn('status', $openStatuses));
            }

            $customerPaginator = $custListQuery->orderBy('name')->paginate($perPage, ['*'], 'cust_page')->withQueryString();
            $allMyCustomers = $customerPaginator->getCollection();

            $mappedCustomers = (clone $baseVisibleCustomers)
                ->with('area')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('name')
                ->limit(100)
                ->get();
        }

        $todayCashCollected = 0;
        $todayCashCount = 0;
        $monthCashCollected = 0;
        $monthCashCount = 0;
        $lastMonthCashCollected = 0;
        $lastMonthCashCount = 0;
        $totalCashAllTime = 0;
        $totalCashAllTimeCount = 0;
        $recentPayments = collect();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth();

        if ($canSeeBilling) {
            $cashBase = Payment::query()
                ->whereNull('voided_at')
                ->where('method', PaymentMethod::Cash->value)
                ->when(! $isAdminOrOwner, fn ($q) => $q->where('received_by', $user->id));

            $todayQuery = (clone $cashBase)->whereDate('paid_at', today());
            $todayCashCollected = (int) (clone $todayQuery)->sum('amount');
            $todayCashCount = (int) (clone $todayQuery)->count();

            $monthQuery = (clone $cashBase)->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()]);
            $monthCashCollected = (int) (clone $monthQuery)->sum('amount');
            $monthCashCount = (int) (clone $monthQuery)->count();

            $lastMonthQuery = (clone $cashBase)->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd]);
            $lastMonthCashCollected = (int) (clone $lastMonthQuery)->sum('amount');
            $lastMonthCashCount = (int) (clone $lastMonthQuery)->count();

            $totalCashAllTime = (int) (clone $cashBase)->sum('amount');
            $totalCashAllTimeCount = (int) (clone $cashBase)->count();

            $recentPayments = (clone $cashBase)
                ->with('customer')
                ->orderByDesc('paid_at')
                ->limit(25)
                ->get();
        }

        // Persentase progres penagihan bulan ini (nyata dari seluruh DB)
        $billingTarget = $monthCashCollected + $totalDue;
        $collectionPercent = $billingTarget > 0
            ? (int) min(100, round(($monthCashCollected / $billingTarget) * 100))
            : ($unpaidTotalCount === 0 ? 100 : 0);

        $urgentTicketCount = $tickets->filter(
            fn (Ticket $t): bool => in_array($t->priority, [TicketPriority::Urgent, TicketPriority::High], true)
        )->count();

        $todayInstallCount = $installs->filter(
            fn (InstallationLead $l): bool => $l->scheduled_at !== null && $l->scheduled_at->isToday()
        )->count();

        $resolvedMonthCount = $canSeeTickets
            ? Ticket::query()
                ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
                ->where('updated_at', '>=', now()->startOfMonth())
                ->when(! $isAdminOrOwner, fn ($q) => $q->where('technician_id', $user->id))
                ->count()
            : 0;

        $ticketTotal = $tickets->count() + $resolvedMonthCount;
        $ticketProgressPercent = $ticketTotal > 0
            ? (int) min(100, round(($resolvedMonthCount / $ticketTotal) * 100))
            : 100;

        $myLeads = InstallationLead::query()
            ->with(['area', 'package'])
            ->where(function ($q) use ($user): void {
                $q->where('registered_by', $user->id)
                    ->orWhere('collector_id', $user->id);
            })
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $assignedAreas = $user->assignedAreas()->orderBy('areas.name')->get();
        $areas = Area::query()->orderBy('name')->get();
        $defaultAreaId = $assignedAreas->first()?->id;
        $packages = Package::query()->where('is_active', true)->orderBy('speed_mbps')->get();

        $roleLabel = $user->roles->first()?->name
            ? (UserRole::tryFrom((string) $user->roles->first()->name)?->label() ?? ucfirst((string) $user->roles->first()->name))
            : 'Petugas';

        $firstName = trim(explode(' ', trim($user->name))[0] ?: $user->name);
        $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'TC';
        $notifCount = $canSeeBilling
            ? ($ewsCounts['critical'] + $ewsCounts['warning'] + $ewsCounts['today'])
            : $urgentTicketCount;

        $paymentChannels = PaymentChannels::all();
        $qrisInfo = PaymentChannels::qrisInfo();
        $paymentShareText = PaymentChannels::shareText($paymentChannels, $qrisInfo, $businessName);

        $depositSummary = $canSeeBilling
            ? app(CollectorDepositService::class)->cashSummary($user)
            : [
                'total_cash_collected' => 0,
                'total_approved' => 0,
                'total_pending' => 0,
                'cash_on_hand' => 0,
                'unsubmitted_cash' => 0,
                'raw_balance' => 0,
            ];

        $myDeposits = $canSeeBilling
            ? CollectorDeposit::query()
                ->with(['receiver'])
                ->where('collector_id', $user->id)
                ->orderByDesc('deposited_at')
                ->orderByDesc('id')
                ->limit(15)
                ->get()
            : collect();

        return view('field.pwa', [
            'businessName' => $businessName,
            'paymentChannels' => $paymentChannels,
            'qrisInfo' => $qrisInfo,
            'paymentShareText' => $paymentShareText,
            'depositSummary' => $depositSummary,
            'myDeposits' => $myDeposits,
            'user' => $user,
            'firstName' => $firstName,
            'initials' => $initials,
            'roleLabel' => $roleLabel,
            'isAdminOrOwner' => $isAdminOrOwner,
            'isCollectorRole' => $isCollectorRole,
            'canSeeTickets' => $canSeeTickets,
            'canSeeBilling' => $canSeeBilling,
            'notifCount' => $notifCount,
            'tickets' => $tickets,
            'installs' => $installs,
            'allMyCustomers' => $allMyCustomers,
            'unpaidCustomers' => $unpaidCustomers,
            'unpaidTotalCount' => $unpaidTotalCount,
            'billingPaginator' => $billingPaginator,
            'customerPaginator' => $customerPaginator,
            'mappedCustomers' => $mappedCustomers,
            'billQuery' => $billQuery,
            'billEws' => $billEws,
            'billDueDay' => $billDueDay,
            'billSort' => $billSort,
            'custQuery' => $custQuery,
            'custFilter' => $custFilter,
            'billingItems' => $billingItems,
            'highlightItems' => $highlightItems,
            'dueDayCounts' => $dueDayCounts,
            'ewsCounts' => $ewsCounts,
            'graceDays' => $graceDays,
            'totalDue' => $totalDue,
            'overdueCount' => $overdueCount,
            'isolatedCount' => $isolatedCount,
            'todayCashCollected' => $todayCashCollected,
            'todayCashCount' => $todayCashCount,
            'monthCashCollected' => $monthCashCollected,
            'monthCashCount' => $monthCashCount,
            'lastMonthCashCollected' => $lastMonthCashCollected,
            'lastMonthCashCount' => $lastMonthCashCount,
            'currentMonthLabel' => now()->translatedFormat('F Y'),
            'lastMonthLabel' => $lastMonthStart->translatedFormat('F Y'),
            'totalCashAllTime' => $totalCashAllTime,
            'totalCashAllTimeCount' => $totalCashAllTimeCount,
            'customerCounts' => $customerCounts,
            'collectionPercent' => $collectionPercent,
            'recentPayments' => $recentPayments,
            'urgentTicketCount' => $urgentTicketCount,
            'todayInstallCount' => $todayInstallCount,
            'resolvedMonthCount' => $resolvedMonthCount,
            'ticketProgressPercent' => $ticketProgressPercent,
            'myLeads' => $myLeads,
            'assignedAreas' => $assignedAreas,
            'areas' => $areas,
            'defaultAreaId' => $defaultAreaId,
            'packages' => $packages,
        ]);
    }

    public function recordCashPayment(Request $request, PaymentService $payments): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && $user->is_active && ($user->can('payments.record') || $user->can('payments.record_cash')),
            403
        );

        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:300'],
        ], [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min' => 'Nominal pembayaran harus lebih dari Rp 0.',
        ]);

        $customer = Customer::query()->findOrFail((int) $validated['customer_id']);

        try {
            $payment = $payments->recordPayment(
                customer: $customer,
                amount: (int) $validated['amount'],
                method: PaymentMethod::Cash,
                receiver: $user,
                paidAt: now(),
                notes: isset($validated['notes']) ? trim($validated['notes']) : null,
            );

            $extra = $payment->unallocated_amount > 0
                ? ' Kelebihan '.Money::formatRupiah($payment->unallocated_amount).' masuk saldo.'
                : '';

            return redirect()
                ->to(route('field.pwa').'#tagihan')
                ->with('status', "Pembayaran {$customer->name} tercatat ({$payment->receipt_number}).{$extra}");
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->to(route('field.pwa').'#tagihan')
                ->withErrors(['amount' => $e->getMessage()]);
        } catch (Throwable) {
            return redirect()
                ->to(route('field.pwa').'#tagihan')
                ->withErrors(['amount' => 'Gagal mencatat pembayaran. Silakan coba lagi.']);
        }
    }

    public function registerLead(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:500'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama lengkap calon pelanggan wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'address.required' => 'Alamat pemasangan wajib diisi.',
        ]);

        $isCollector = $user->hasRole(UserRole::Collector->value);

        $lead = InstallationLead::query()->create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'address' => trim($validated['address']),
            'area_id' => $validated['area_id'] ?? null,
            'package_id' => $validated['package_id'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'registered_by' => $user->id,
            'collector_id' => $isCollector ? $user->id : null,
            'status' => 'new',
        ]);

        return redirect()
            ->to(route('field.pwa').'#daftar')
            ->with('status', "Pendaftaran {$lead->name} berhasil disimpan & diteruskan ke admin.");
    }

    public function submitDeposit(Request $request, CollectorDepositService $deposits): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && $user->is_active && ($user->can('payments.record') || $user->can('payments.record_cash') || $user->can('reports.own_deposit')),
            403
        );

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'in:cash,transfer'],
            'notes' => ['nullable', 'string', 'max:300'],
            'proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ], [
            'amount.required' => 'Nominal setoran wajib diisi.',
            'amount.min' => 'Nominal setoran harus lebih dari Rp 0.',
            'proof.image' => 'Bukti setoran harus berupa gambar (PNG/JPG/WEBP).',
            'proof.max' => 'Ukuran bukti maksimal 3 MB.',
        ]);

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('collector-deposits', 'local');
        }

        try {
            $deposit = $deposits->submitByCollector(
                collector: $user,
                amount: (int) $validated['amount'],
                method: (string) $validated['method'],
                proofPath: $proofPath,
                notes: isset($validated['notes']) ? trim($validated['notes']) : null,
            );

            return redirect()
                ->to(route('field.pwa').'#setoran')
                ->with('status', "Pengajuan setoran {$deposit->code} sebesar ".Money::formatRupiah($deposit->amount).' dikirim ke Owner/Admin.');
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->to(route('field.pwa').'#setoran')
                ->withErrors(['deposit_amount' => $e->getMessage()]);
        } catch (Throwable) {
            return redirect()
                ->to(route('field.pwa').'#setoran')
                ->withErrors(['deposit_amount' => 'Gagal mengirim pengajuan setoran. Silakan coba lagi.']);
        }
    }

    public function qrisImage(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $qris = PaymentChannels::qrisInfo();
        abort_unless($qris['has_image'] && $qris['path'] !== null, 404);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $absolutePath = $disk->path($qris['path']);
        $mime = $disk->mimeType($qris['path']) ?: 'image/png';

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('filament.admin.auth.login');
    }
}
