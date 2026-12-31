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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FieldPwaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $canSeeTickets = $user->hasAnyRole(['owner', 'admin', 'technician', 'teknisi']) || $user->can('tickets.manage');
        $canSeeBilling = $user->hasAnyRole(['owner', 'admin', 'collector', 'kolektor'])
            || $user->can('invoices.view')
            || $user->can('payments.record_cash');
        $isCollectorRole = $user->hasRole(UserRole::Collector->value);

        $tickets = $canSeeTickets
            ? Ticket::query()
                ->with('customer.area')
                ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
                ->when(
                    ! $user->hasAnyRole(['owner', 'admin']),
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
                    ! $user->hasAnyRole(['owner', 'admin']),
                    fn ($q) => $q->where(fn ($qq) => $qq->where('technician_id', $user->id)->orWhereNull('technician_id'))
                )
                ->orderBy('scheduled_at')
                ->limit(40)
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
        if ($canSeeBilling) {
            $cashQuery = Payment::query()
                ->whereNull('voided_at')
                ->where('method', PaymentMethod::Cash->value)
                ->whereDate('paid_at', today())
                ->when(! $user->hasAnyRole(['owner', 'admin']), fn ($q) => $q->where('received_by', $user->id));

            $todayCashCollected = (int) (clone $cashQuery)->sum('amount');
            $todayCashCount = (int) (clone $cashQuery)->count();
        }

        $urgentTicketCount = $tickets->filter(
            fn (Ticket $t): bool => in_array($t->priority, [TicketPriority::Urgent, TicketPriority::High], true)
        )->count();

        $todayInstallCount = $installs->filter(
            fn (InstallationLead $l): bool => $l->scheduled_at !== null && $l->scheduled_at->isToday()
        )->count();

        $myLeads = InstallationLead::query()
            ->with(['area', 'package'])
            ->where(function ($q) use ($user): void {
                $q->where('registered_by', $user->id)
                    ->orWhere('collector_id', $user->id);
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $areas = Area::query()->orderBy('name')->get();
        $defaultAreaId = $user->assignedAreas()->orderBy('areas.id')->value('areas.id');
        $packages = Package::query()->where('is_active', true)->orderBy('speed_mbps')->get();

        $roleLabel = $user->roles->first()?->name
            ? (UserRole::tryFrom((string) $user->roles->first()->name)?->label() ?? ucfirst((string) $user->roles->first()->name))
            : 'Petugas';

        return view('field.pwa', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
            'user' => $user,
            'roleLabel' => $roleLabel,
            'isCollectorRole' => $isCollectorRole,
            'canSeeTickets' => $canSeeTickets,
            'canSeeBilling' => $canSeeBilling,
            'tickets' => $tickets,
            'installs' => $installs,
            'unpaidCustomers' => $unpaidCustomers,
            'totalDue' => $totalDue,
            'overdueCount' => $overdueCount,
            'isolatedCount' => $isolatedCount,
            'todayCashCollected' => $todayCashCollected,
            'todayCashCount' => $todayCashCount,
            'urgentTicketCount' => $urgentTicketCount,
            'todayInstallCount' => $todayInstallCount,
            'myLeads' => $myLeads,
            'areas' => $areas,
            'defaultAreaId' => $defaultAreaId,
            'packages' => $packages,
        ]);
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
            ->to(route('field.pwa').'#daftar-baru')
            ->with('status', "Pendaftaran {$lead->name} berhasil disimpan & diteruskan ke admin untuk jadwal pemasangan.");
    }
}
