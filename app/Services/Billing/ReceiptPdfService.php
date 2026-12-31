<?php

namespace App\Services\Billing;

use App\Models\Payment;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ReceiptPdfService
{
    public function download(Payment $payment): Response
    {
        $payment->loadMissing(['customer.area', 'customer.package', 'receiver', 'voider', 'allocations.invoice']);

        $businessName = (string) Setting::getValue('business.name', config('app.name', 'TantriCell'));
        $safeNumber = str_replace('/', '-', $payment->receipt_number);

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'businessName' => $businessName,
        ])->setPaper('a5', 'landscape');

        return $pdf->download("kwitansi-{$safeNumber}.pdf");
    }
}
