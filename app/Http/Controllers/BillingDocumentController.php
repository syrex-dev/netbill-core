<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Billing\ReceiptPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BillingDocumentController extends Controller
{
    public function downloadReceipt(Payment $payment, ReceiptPdfService $service): Response
    {
        Gate::authorize('view', $payment);

        return $service->download($payment);
    }

    public function downloadProof(Payment $payment): BinaryFileResponse
    {
        Gate::authorize('view', $payment);

        $disk = Storage::disk('local');
        abort_unless($payment->proof_path && $disk->exists($payment->proof_path), 404);

        return response()->download($disk->path($payment->proof_path));
    }
}
