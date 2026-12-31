<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Services\Exports\CustomerExportService;
use App\Services\Exports\InvoiceExportService;
use App\Services\Exports\PaymentExportService;
use App\Services\Imports\CustomerTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DataTransferController extends Controller
{
    public function downloadCustomerTemplate(string $format, CustomerTemplateService $service): BinaryFileResponse
    {
        abort_unless(Gate::allows('create', ImportBatch::class), 403);
        abort_unless(in_array(strtolower($format), ['xlsx', 'csv'], true), 404);

        return $service->download($format);
    }

    public function downloadImportErrors(ImportBatch $importBatch): BinaryFileResponse
    {
        Gate::authorize('downloadErrors', $importBatch);

        $disk = Storage::disk('local');
        abort_unless($importBatch->error_report_path && $disk->exists($importBatch->error_report_path), 404);

        $absolutePath = $disk->path($importBatch->error_report_path);

        return response()->download(
            $absolutePath,
            "baris-gagal-impor-{$importBatch->id}.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportCustomers(Request $request, CustomerExportService $service): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('customers.view'), 403);

        return $service->download($user, [
            'status' => $request->query('status'),
            'area_id' => $request->query('area_id'),
            'package_id' => $request->query('package_id'),
        ]);
    }

    public function exportInvoices(Request $request, InvoiceExportService $service): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('invoices.view'), 403);

        return $service->download($user, [
            'status' => $request->query('status'),
            'period' => $request->query('period'),
        ]);
    }

    public function exportPayments(Request $request, PaymentExportService $service): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('payments.record') || $user->can('payments.record_cash')), 403);

        return $service->download($user, [
            'method' => $request->query('method'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ]);
    }
}
