<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Setting;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FieldPwaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $canSeeTickets = $user->hasAnyRole(['owner', 'admin', 'technician']) || $user->can('tickets.manage');
        $canSeeBilling = $user->hasAnyRole(['owner', 'admin', 'collector'])
            || $user->can('invoices.view')
            || $user->can('payments.record_cash');

        $tickets = $canSeeTickets
            ? Ticket::query()
                ->with('customer')
                ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
                ->when(
                    ! $user->hasAnyRole(['owner', 'admin']),
                    fn ($q) => $q->where(fn ($qq) => $qq->where('technician_id', $user->id)->orWhereNull('technician_id'))
                )
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END DESC")
                ->orderBy('created_at')
                ->limit(30)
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
                ->limit(30)
                ->get()
            : collect();

        $unpaidCustomers = $canSeeBilling
            ? Customer::query()
                ->with(['area', 'invoices' => fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])])
                ->visibleTo($user)
                ->whereHas('invoices', fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value]))
                ->orderBy('name')
                ->limit(50)
                ->get()
            : collect();

        return view('field.pwa', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
            'user' => $user,
            'canSeeTickets' => $canSeeTickets,
            'canSeeBilling' => $canSeeBilling,
            'tickets' => $tickets,
            'installs' => $installs,
            'unpaidCustomers' => $unpaidCustomers,
        ]);
    }
}
