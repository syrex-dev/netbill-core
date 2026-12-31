<?php

namespace App\Services\Exports;

use App\Enums\CustomerStatus;
use App\Support\SpreadsheetSafeCell;
use App\Models\Customer;
use App\Models\User;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerExportService
{
    /**
     * @param  array{status?: string|null, area_id?: int|string|null, package_id?: int|string|null}  $filters
     */
    public function download(User $user, array $filters = []): BinaryFileResponse
    {
        $query = Customer::query()
            ->with(['area', 'package'])
            ->visibleTo($user)
            ->orderBy('code');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['area_id'])) {
            $query->where('area_id', (int) $filters['area_id']);
        }

        if (! empty($filters['package_id'])) {
            $query->where('package_id', (int) $filters['package_id']);
        }

        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $timestamp = now()->format('Ymd-His');
        $tmpPath = "{$dir}/pelanggan-{$timestamp}-".uniqid().'.xlsx';

        $headers = [
            'Kode',
            'Nama',
            'Nomor WA',
            'Alamat',
            'Wilayah',
            'RT',
            'RW',
            'ODP',
            'Paket',
            'Kecepatan (Mbps)',
            'Harga (Rp)',
            'Username PPPoE',
            'Jatuh Tempo',
            'Status',
            'Tanggal Pasang',
            'Saldo (Rp)',
            'Kecuali Isolir',
            'Stop Pengumuman WA',
            'Catatan',
        ];

        $headerStyle = (new Style)->setFontBold();
        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        $query->chunk(500, function ($customers) use ($writer): void {
            foreach ($customers as $customer) {
                $statusLabel = $customer->status instanceof CustomerStatus
                    ? $customer->status->label()
                    : (string) $customer->status;

                $writer->addRow(Row::fromValues(SpreadsheetSafeCell::sanitizeRow([
                    $customer->code,
                    $customer->name,
                    $customer->phone,
                    $customer->address,
                    $customer->area?->name ?? '',
                    $customer->area?->rt ?? '',
                    $customer->area?->rw ?? '',
                    $customer->area?->odp ?? '',
                    $customer->package?->name ?? '',
                    $customer->package?->speed_mbps ?? '',
                    $customer->package?->price ?? '',
                    $customer->pppoe_username ?? '',
                    $customer->due_day,
                    $statusLabel,
                    $customer->installed_at?->format('Y-m-d') ?? '',
                    (int) $customer->credit_balance,
                    $customer->isolation_exempt ? 'Ya' : 'Tidak',
                    $customer->broadcast_opt_out ? 'Ya' : 'Tidak',
                    $customer->notes ?? '',
                ])));
            }
        });

        $writer->close();

        return response()->download($tmpPath, "data-pelanggan-{$timestamp}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
