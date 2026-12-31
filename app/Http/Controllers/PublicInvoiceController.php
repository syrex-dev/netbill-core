<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicInvoiceController extends Controller
{
    public function show(string $token): View
    {
        return view('public.invoice', $this->buildInvoiceData($token));
    }

    public function downloadPdf(string $token): Response
    {
        $data = $this->buildInvoiceData($token);
        /** @var Invoice $invoice */
        $invoice = $data['invoice'];
        $safeNumber = str_replace(['/', '\\', ' '], '-', $invoice->number);

        return Pdf::loadView('pdf.invoice', $data)
            ->setPaper('a4', 'portrait')
            ->download("Invoice-{$safeNumber}.pdf");
    }

    /**
     * @return array<string, mixed>
     */
    private function buildInvoiceData(string $token): array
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

        return [
            'invoice' => $invoice,
            'businessName' => $businessName,
            'maskedPhone' => $maskedPhone,
            'bankAccounts' => (string) Setting::getValue('billing.bank_accounts', ''),
            'doorToDoorNote' => (string) Setting::getValue('billing.door_to_door_note', ''),
        ];
    }
}
