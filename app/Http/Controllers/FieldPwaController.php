<?php

namespace App\Http\Controllers;

use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\Billing\PaymentService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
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
                ->with('customer.area')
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
                ->with(['area', 'package'])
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

        $todayCashCollected = 0;
        $todayCashCount = 0;
        $monthCashCollected = 0;
        $monthCashCount = 0;
        $recentPayments = collect();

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

            $recentPayments = (clone $cashBase)
                ->with('customer')
                ->orderByDesc('paid_at')
                ->limit(15)
                ->get();
        }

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
        $notifCount = $canSeeBilling ? $overdueCount : $urgentTicketCount;

        // Sorotan 3 tagihan teratas (isolir/menunggak duluan, nominal terbesar)
        $highlightBills = $unpaidCustomers
            ->sortByDesc(function (Customer $c): int {
                $score = ($c->status === CustomerStatus::Isolated ? 1_000_000_000 : 0)
                    + ($c->invoices->contains(fn ($i) => $i->is_overdue) ? 100_000_000 : 0);

                return $score + (int) $c->invoices->sum(fn ($i) => $i->remaining_amount);
            })
            ->take(3)
            ->values();

        return view('field.pwa', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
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
            'highlightBills' => $highlightBills,
            'totalDue' => $totalDue,
            'overdueCount' => $overdueCount,
            'isolatedCount' => $isolatedCount,
            'todayCashCollected' => $todayCashCollected,
            'todayCashCount' => $todayCashCount,
            'monthCashCollected' => $monthCashCollected,
            'monthCashCount' => $monthCashCount,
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

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('filament.admin.auth.login');
    }
}
