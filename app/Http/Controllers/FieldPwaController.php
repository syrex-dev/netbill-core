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

        $allMyCustomers = $canSeeBilling
            ? Customer::query()
                ->with(['area', 'package', 'invoices' => fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])])
                ->visibleTo($user)
                ->where('status', '!=', CustomerStatus::Stopped->value)
                ->orderBy('name')
                ->limit(120)
                ->get()
            : collect();

        $unpaidCustomers = $canSeeBilling
            ? Customer::query()
                ->with(['area', 'package', 'invoices' => fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])])
                ->visibleTo($user)
                ->whereHas('invoices', fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value]))
                ->orderBy('name')
                ->limit(80)
                ->get()
            : collect();

        $totalDue = (int) $unpaidCustomers->sum(
            fn (Customer $c): int => (int) $c->invoices->sum(fn ($i) => $i->remaining_amount)
        );
        $overdueCount = $unpaidCustomers->filter(
            fn (Customer $c): bool => $c->invoices->contains(fn ($i) => $i->is_overdue)
        )->count();
        $isolatedCount = $unpaidCustomers->filter(
            fn (Customer $c): bool => $c->status === CustomerStatus::Isolated
        )->count();

        // Hitung EWS (Early Warning System) & pesan pengingat WA siap kirim per pelanggan
        $graceDays = max(0, (int) Setting::getValue('billing.isolation_grace_days', 7));
        $businessName = (string) Setting::getValue('business.name', 'TantriCell');
        $todayCarbon = now()->startOfDay();

        $billingItems = [];
        $dueDayCounts = [];
        $ewsCounts = [
            'critical' => 0,
            'warning' => 0,
            'today' => 0,
            'soon' => 0,
            'normal' => 0,
        ];

        foreach ($unpaidCustomers as $cust) {
            $openInvs = $cust->invoices->sortBy('due_date')->values();
            $oldestInv = $openInvs->first();
            $dueAmount = (int) $openInvs->sum(fn ($i) => $i->remaining_amount);
            $isIso = $cust->status === CustomerStatus::Isolated;
            $dueDay = (int) $cust->due_day;
            $dueDayCounts[$dueDay] = ($dueDayCounts[$dueDay] ?? 0) + 1;

            $diffDays = $oldestInv && $oldestInv->due_date
                ? (int) $todayCarbon->diffInDays($oldestInv->due_date->copy()->startOfDay(), false)
                : 99;
            // diffDays < 0 => sudah lewat N hari; diffDays === 0 => JT hari ini; diffDays > 0 => H-N lagi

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

            $ewsCounts[$ewsLevel]++;
            $billingItems[] = [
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
        }

        usort($billingItems, fn (array $a, array $b): int => ($b['ews_score'] <=> $a['ews_score']) ?: ($b['due_amount'] <=> $a['due_amount']));
        ksort($dueDayCounts);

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

        $customerCounts = [
            'all' => $allMyCustomers->count(),
            'active' => $allMyCustomers->filter(fn (Customer $c): bool => $c->status === CustomerStatus::Active)->count(),
            'isolated' => $allMyCustomers->filter(fn (Customer $c): bool => $c->status === CustomerStatus::Isolated)->count(),
            'unpaid' => $allMyCustomers->filter(fn (Customer $c): bool => $c->invoices->sum(fn ($i) => $i->remaining_amount) > 0)->count(),
        ];

        // Persentase progres penagihan bulan ini (nyata dari DB)
        $billingTarget = $monthCashCollected + $totalDue;
        $collectionPercent = $billingTarget > 0
            ? (int) min(100, round(($monthCashCollected / $billingTarget) * 100))
            : ($unpaidCustomers->isEmpty() ? 100 : 0);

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

        // Sorotan 3 tagihan paling mendesak (berdasarkan skor EWS tertinggi)
        $highlightItems = array_slice($billingItems, 0, 3);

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
