<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\View\View;

class PublicInvoiceController extends Controller
{
    public function show(string $token): View
    {
        $invoice = Invoice::query()
            ->with(['customer.package', 'customer.area', 'items', 'allocations.payment'])
            ->where('public_token', $token)
            ->firstOrFail();

        $businessName = (string) Setting::getValue('business.name', config('app.name', 'TantriCell'));

        $phone = (string) ($invoice->customer?->phone ?? '');
        $maskedPhone = strlen($phone) > 7
            ? substr($phone, 0, 5).str_repeat('*', max(3, strlen($phone) - 8)).substr($phone, -3)
            : $phone;

        return view('public.invoice', [
            'invoice' => $invoice,
            'businessName' => $businessName,
            'maskedPhone' => $maskedPhone,
            'bankAccounts' => (string) Setting::getValue('billing.bank_accounts', ''),
            'doorToDoorNote' => (string) Setting::getValue('billing.door_to_door_note', ''),
        ]);
    }
}
