<?php

namespace App\Services\Exports;

use App\Models\Payment;
use App\Support\SpreadsheetSafeCell;
use App\Models\User;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentExportService
{
    /**
     * @param  array{method?: string|null, from?: string|null, to?: string|null}  $filters
     */
    public function download(User $user, array $filters = []): BinaryFileResponse
    {
        $query = Payment::query()
            ->with(['customer.area', 'receiver'])
            ->visibleTo($user)
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if (! empty($filters['method'])) {
            $query->where('method', $filters['method']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('paid_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('paid_at', '<=', $filters['to']);
        }

        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $timestamp = now()->format('Ymd-His');
        $tmpPath = "{$dir}/pembayaran-{$timestamp}-".uniqid().'.xlsx';

        $headers = [
            'Nomor Kwitansi',
            'Kode Pelanggan',
            'Nama Pelanggan',
            'Wilayah',
            'Nominal (Rp)',
            'Masuk Saldo (Rp)',
            'Metode',
            'Tanggal Bayar',
            'Diterima Oleh',
            'Status',
            'Alasan Batal',
            'Catatan',
        ];

        $headerStyle = (new Style)->setFontBold();
        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        $query->chunk(500, function ($payments) use ($writer): void {
            foreach ($payments as $payment) {
                $writer->addRow(Row::fromValues(SpreadsheetSafeCell::sanitizeRow([
                    $payment->receipt_number,
                    $payment->customer?->code ?? '',
                    $payment->customer?->name ?? '',
                    $payment->customer?->area?->name ?? '',
                    (int) $payment->amount,
                    (int) $payment->unallocated_amount,
                    $payment->method?->label() ?? '',
                    $payment->paid_at?->format('Y-m-d H:i') ?? '',
                    $payment->receiver?->name ?? '',
                    $payment->isVoided() ? 'Dibatalkan' : 'Aktif',
                    $payment->void_reason ?? '',
                    $payment->notes ?? '',
                ])));
            }
        });

        $writer->close();

        return response()->download($tmpPath, "data-pembayaran-{$timestamp}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
