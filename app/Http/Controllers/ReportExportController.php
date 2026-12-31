<?php

namespace App\Http\Controllers;

use App\Services\Reports\ReportService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportController extends Controller
{
    public function profitLoss(Request $request, string $format, ReportService $reports): BinaryFileResponse|Response
    {
        abort_unless($request->user()?->can('reports.finance'), 403);
        $month = (string) $request->query('month', now()->format('Y-m'));
        abort_unless((bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month), 422, 'Format bulan harus YYYY-MM.');
        $data = $reports->profitAndLoss($month);

        $headers = ['Kategori Pengeluaran', 'Nominal (Rp)'];
        $rows = array_map(fn (array $r): array => [$r['category'], $format === 'pdf' ? Money::formatRupiah($r['amount']) : $r['amount']], $data['expenses_by_category']);

        if ($format === 'pdf') {
            return $reports->exportPdf(
                title: 'Laporan Laba Rugi Bulanan',
                subtitle: "Periode: {$month}",
                headers: $headers,
                rows: $rows,
                summary: [
                    'Total Pemasukan' => Money::formatRupiah($data['income']),
                    'Total Pengeluaran' => Money::formatRupiah($data['total_expenses']),
                    'Laba / Rugi Bersih' => Money::formatRupiah($data['net_profit']),
                ],
                filename: "laba-rugi-{$month}.pdf",
            );
        }

        $rows[] = ['---', 0];
        $rows[] = ['Total Pemasukan', $data['income']];
        $rows[] = ['Total Pengeluaran', $data['total_expenses']];
        $rows[] = ['Laba / Rugi Bersih', $data['net_profit']];

        return $reports->exportExcel($headers, $rows, "laba-rugi-{$month}.xlsx");
    }

    public function arrears(Request $request, string $format, ReportService $reports): BinaryFileResponse|Response
    {
        abort_unless($request->user()?->can('reports.arrears') || $request->user()?->can('reports.finance'), 403);
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;
        $data = $reports->arrears($areaId);

        $headers = ['No. Tagihan', 'Kode', 'Pelanggan', 'No. WA', 'Wilayah', 'Periode', 'Jatuh Tempo', 'Telat (Hari)', 'Sisa (Rp)'];
        $rows = array_map(fn (array $r): array => [
            $r['number'],
            $r['code'],
            $r['customer'],
            $r['phone'],
            $r['area'],
            $r['period'],
            $r['due_date'],
            $format === 'pdf' ? (string) $r['days_overdue'] : $r['days_overdue'],
            $format === 'pdf' ? Money::formatRupiah($r['remaining']) : $r['remaining'],
        ], $data['rows']);

        if ($format === 'pdf') {
            return $reports->exportPdf(
                title: 'Laporan Tunggakan Pelanggan',
                subtitle: 'Dicetak: '.now()->format('d/m/Y H:i').' WIB',
                headers: $headers,
                rows: $rows,
                summary: [
                    'Jumlah Tagihan Menunggak' => (string) $data['count'],
                    'Total Tunggakan' => Money::formatRupiah($data['total_arrears']),
                ],
                filename: 'laporan-tunggakan.pdf',
            );
        }

        return $reports->exportExcel($headers, $rows, 'laporan-tunggakan.xlsx');
    }

    public function revenue(Request $request, string $format, ReportService $reports): BinaryFileResponse|Response
    {
        abort_unless($request->user()?->can('reports.finance'), 403);
        $month = (string) $request->query('month', now()->format('Y-m'));
        abort_unless((bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month), 422, 'Format bulan harus YYYY-MM.');
        $data = $reports->revenueByAreaAndPackage($month);

        $headers = ['Kelompok', 'Nama', 'Jumlah Transaksi', 'Total (Rp)'];
        $rows = [];
        foreach ($data['by_area'] as $r) {
            $rows[] = ['Wilayah', $r['name'], $format === 'pdf' ? (string) $r['count'] : $r['count'], $format === 'pdf' ? Money::formatRupiah($r['total']) : $r['total']];
        }
        foreach ($data['by_package'] as $r) {
            $rows[] = ['Paket', $r['name'], $format === 'pdf' ? (string) $r['count'] : $r['count'], $format === 'pdf' ? Money::formatRupiah($r['total']) : $r['total']];
        }

        if ($format === 'pdf') {
            return $reports->exportPdf(
                title: 'Laporan Pemasukan per Wilayah & Paket',
                subtitle: "Periode: {$month}",
                headers: $headers,
                rows: $rows,
                summary: ['Total Pemasukan' => Money::formatRupiah($data['grand_total'])],
                filename: "pemasukan-wilayah-paket-{$month}.pdf",
            );
        }

        return $reports->exportExcel($headers, $rows, "pemasukan-wilayah-paket-{$month}.xlsx");
    }

    public function collectorDeposits(Request $request, string $format, ReportService $reports): BinaryFileResponse|Response
    {
        $user = $request->user();
        abort_unless($user && ($user->can('reports.finance') || $user->can('reports.own_deposit')), 403);

        $from = (string) $request->query('from', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', now()->toDateString());
        abort_unless((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $to), 422, 'Format tanggal harus YYYY-MM-DD.');
        $data = $reports->collectorDeposits($user, $from, $to);

        $headers = ['Kolektor / Penerima', 'Jumlah Pembayaran Tunai', 'Total Setoran (Rp)'];
        $rows = array_map(fn (array $r): array => [
            $r['collector'],
            $format === 'pdf' ? (string) $r['count'] : $r['count'],
            $format === 'pdf' ? Money::formatRupiah($r['total']) : $r['total'],
        ], $data['rows']);

        if ($format === 'pdf') {
            return $reports->exportPdf(
                title: 'Laporan Setoran Tunai Kolektor',
                subtitle: "Periode: {$data['from']} s/d {$data['to']}",
                headers: $headers,
                rows: $rows,
                summary: ['Total Setoran Tunai' => Money::formatRupiah($data['grand_total'])],
                filename: "setoran-kolektor-{$data['from']}-{$data['to']}.pdf",
            );
        }

        return $reports->exportExcel($headers, $rows, "setoran-kolektor-{$data['from']}-{$data['to']}.xlsx");
    }
}
