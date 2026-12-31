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

        $tickets = Ticket::query()
            ->with('customer')
            ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
            ->when(
                ! $user->hasAnyRole(['owner', 'admin']),
                fn ($q) => $q->where(fn ($qq) => $qq->where('technician_id', $user->id)->orWhereNull('technician_id'))
            )
            ->orderByDesc('priority')
            ->orderBy('created_at')
            ->limit(30)
            ->get();

        $installs = InstallationLead::query()
            ->with(['area', 'package'])
            ->where('status', 'scheduled')
            ->when(
                ! $user->hasAnyRole(['owner', 'admin']),
                fn ($q) => $q->where(fn ($qq) => $qq->where('technician_id', $user->id)->orWhereNull('technician_id'))
            )
            ->orderBy('scheduled_at')
            ->limit(30)
            ->get();

        $unpaidCustomers = Customer::query()
            ->with(['area', 'invoices' => fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])])
            ->visibleTo($user)
            ->whereHas('invoices', fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value]))
            ->orderBy('name')
            ->limit(50)
            ->get();

        return view('field.pwa', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
            'user' => $user,
            'tickets' => $tickets,
            'installs' => $installs,
            'unpaidCustomers' => $unpaidCustomers,
        ]);
    }
}
