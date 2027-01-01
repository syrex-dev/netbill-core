<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CollectorDeposit;
use App\Models\Payment;
use App\Services\Billing\ReceiptPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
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

    public function downloadCollectorDepositProof(CollectorDeposit $collectorDeposit): BinaryFileResponse
    {
        $user = Auth::user();
        abort_unless(
            $user && (
                $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])
                || $user->can('payments.record')
                || $user->can('reports.finance')
                || $collectorDeposit->collector_id === $user->id
            ),
            403
        );

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($collectorDeposit->proof_path && $disk->exists($collectorDeposit->proof_path), 404);

        return response()->download($disk->path($collectorDeposit->proof_path));
    }
}
