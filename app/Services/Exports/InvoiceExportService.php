<?php

namespace App\Services\Exports;

use App\Models\Invoice;
use App\Support\SpreadsheetSafeCell;
use App\Models\User;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceExportService
{
    /**
     * @param  array{status?: string|null, period?: string|null}  $filters
     */
    public function download(User $user, array $filters = []): BinaryFileResponse
    {
        $query = Invoice::query()
            ->with(['customer.area', 'customer.package'])
            ->visibleTo($user)
            ->orderByDesc('due_date')
            ->orderByDesc('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['period'])) {
            $query->where('period', $filters['period']);
        }

        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $timestamp = now()->format('Ymd-His');
        $tmpPath = "{$dir}/tagihan-{$timestamp}-".uniqid().'.xlsx';

        $headers = [
            'Nomor Tagihan',
            'Kode Pelanggan',
            'Nama Pelanggan',
            'Wilayah',
            'Jenis',
            'Periode',
            'Jatuh Tempo',
            'Subtotal (Rp)',
            'Diskon (Rp)',
            'Total (Rp)',
            'Dibayar (Rp)',
            'Sisa (Rp)',
            'Status',
            'Menunggak',
        ];

        $headerStyle = (new Style)->setFontBold();
        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        $query->chunk(500, function ($invoices) use ($writer): void {
            foreach ($invoices as $invoice) {
                $writer->addRow(Row::fromValues(SpreadsheetSafeCell::sanitizeRow([
                    $invoice->number,
                    $invoice->customer?->code ?? '',
                    $invoice->customer?->name ?? '',
                    $invoice->customer?->area?->name ?? '',
                    $invoice->type?->label() ?? '',
                    $invoice->period ?? '',
                    $invoice->due_date?->format('Y-m-d') ?? '',
                    (int) $invoice->subtotal,
                    (int) $invoice->discount_amount,
                    (int) $invoice->total,
                    (int) $invoice->paid_amount,
                    (int) $invoice->remaining_amount,
                    $invoice->status?->label() ?? '',
                    $invoice->is_overdue ? 'Ya' : 'Tidak',
                ])));
            }
        });

        $writer->close();

        return response()->download($tmpPath, "data-tagihan-{$timestamp}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
