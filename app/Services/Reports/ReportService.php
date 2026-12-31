<?php

namespace App\Services\Reports;

use App\Enums\ExpenseCategory;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\SpreadsheetSafeCell;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportService
{
    /**
     * Laporan laba rugi bulanan (pemasukan vs pengeluaran per kategori).
     *
     * @return array{month: string, income: int, expenses_by_category: list<array{category: string, amount: int}>, total_expenses: int, net_profit: int, payment_count: int}
     */
    public function profitAndLoss(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', "{$month}-01")->startOfMonth();
        $end = $start->endOfMonth();

        $incomeQuery = Payment::query()
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$start, $end]);

        $income = (int) $incomeQuery->sum('amount');
        $paymentCount = (int) $incomeQuery->count();

        $expenseRows = Expense::query()
            ->select('category', DB::raw('SUM(amount) as total'))
            ->whereBetween('spent_at', [$start->toDateString(), $end->toDateString()])
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row): array {
                $cat = $row->category instanceof ExpenseCategory
                    ? $row->category->label()
                    : (ExpenseCategory::tryFrom((string) $row->category)?->label() ?? (string) $row->category);

                return [
                    'category' => $cat,
                    'amount' => (int) $row->total,
                ];
            })
            ->all();

        $totalExpenses = array_sum(array_column($expenseRows, 'amount'));

        return [
            'month' => $month,
            'income' => $income,
            'expenses_by_category' => $expenseRows,
            'total_expenses' => $totalExpenses,
            'net_profit' => $income - $totalExpenses,
            'payment_count' => $paymentCount,
        ];
    }

    /**
     * Laporan tunggakan (tagihan belum lunas yang melewati jatuh tempo).
     *
     * @return array{rows: list<array{number: string, customer: string, code: string, phone: string, area: string, period: string, due_date: string, days_overdue: int, remaining: int}>, total_arrears: int, count: int}
     */
    public function arrears(?int $areaId = null): array
    {
        $today = CarbonImmutable::today();

        $query = Invoice::query()
            ->with(['customer.area'])
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->whereDate('due_date', '<', $today->toDateString())
            ->orderBy('due_date');

        if ($areaId) {
            $query->whereHas('customer', fn ($q) => $q->where('area_id', $areaId));
        }

        $rows = [];
        $totalArrears = 0;

        foreach ($query->get() as $invoice) {
            $remaining = $invoice->remaining_amount;
            $daysOverdue = (int) $invoice->due_date->diffInDays($today);
            $totalArrears += $remaining;

            $rows[] = [
                'number' => $invoice->number,
                'customer' => $invoice->customer?->name ?? '-',
                'code' => $invoice->customer?->code ?? '-',
                'phone' => $invoice->customer?->phone ?? '-',
                'area' => $invoice->customer?->area?->name ?? 'Tanpa Wilayah',
                'period' => $invoice->period ?? '-',
                'due_date' => $invoice->due_date->format('Y-m-d'),
                'days_overdue' => $daysOverdue,
                'remaining' => $remaining,
            ];
        }

        return [
            'rows' => $rows,
            'total_arrears' => $totalArrears,
            'count' => count($rows),
        ];
    }

    /**
     * Pemasukan aktif per wilayah dan per paket dalam satu bulan.
     *
     * @return array{month: string, by_area: list<array{name: string, count: int, total: int}>, by_package: list<array{name: string, count: int, total: int}>, grand_total: int}
     */
    public function revenueByAreaAndPackage(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', "{$month}-01")->startOfMonth();
        $end = $start->endOfMonth();

        $payments = Payment::query()
            ->with(['customer.area', 'customer.package'])
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get();

        $byArea = $this->groupPayments($payments, fn (Payment $p): string => $p->customer?->area?->name ?? 'Tanpa Wilayah');
        $byPackage = $this->groupPayments($payments, fn (Payment $p): string => $p->customer?->package?->name ?? 'Tanpa Paket');

        return [
            'month' => $month,
            'by_area' => $byArea,
            'by_package' => $byPackage,
            'grand_total' => (int) $payments->sum('amount'),
        ];
    }

    /**
     * Rekap setoran tunai kolektor per rentang tanggal.
     *
     * @return array{from: string, to: string, rows: list<array{collector: string, count: int, total: int}>, grand_total: int}
     */
    public function collectorDeposits(User $viewer, string $from, string $to): array
    {
        $start = CarbonImmutable::parse($from)->startOfDay();
        $end = CarbonImmutable::parse($to)->endOfDay();

        $query = Payment::query()
            ->with('receiver')
            ->whereNull('voided_at')
            ->where('method', PaymentMethod::Cash->value)
            ->whereBetween('paid_at', [$start, $end]);

        if (! $viewer->can('reports.finance')) {
            $query->where('received_by', $viewer->id);
        }

        $payments = $query->get();

        $rows = $this->groupPayments($payments, fn (Payment $p): string => $p->receiver?->name ?? 'Tidak diketahui');

        $formatted = array_map(fn (array $r): array => [
            'collector' => $r['name'],
            'count' => $r['count'],
            'total' => $r['total'],
        ], $rows);

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'rows' => $formatted,
            'grand_total' => (int) $payments->sum('amount'),
        ];
    }

    /**
     * Data grafik pemasukan 12 bulan terakhir (termasuk bulan berjalan).
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function incomeLast12Months(): array
    {
        $end = CarbonImmutable::now()->endOfMonth();
        $start = $end->subMonths(11)->startOfMonth();

        $raw = Payment::query()
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Payment $p): string => $p->paid_at->format('Y-m'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');
            $labels[] = $month->translatedFormat('M y');
            $values[] = (int) ($raw->get($key)?->sum('amount') ?? 0);
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float>>  $rows
     */
    public function exportExcel(array $headers, array $rows, string $filename): BinaryFileResponse
    {
        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tmpPath = "{$dir}/".uniqid('report-', true).'.xlsx';
        $headerStyle = (new Style)->setFontBold();

        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(SpreadsheetSafeCell::sanitizeRow($headers), $headerStyle));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(SpreadsheetSafeCell::sanitizeRow($row)));
        }

        $writer->close();

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  array<string, string>  $summary
     */
    public function exportPdf(string $title, string $subtitle, array $headers, array $rows, array $summary, string $filename): Response
    {
        $pdf = Pdf::loadView('pdf.report', [
            'title' => $title,
            'subtitle' => $subtitle,
            'headers' => $headers,
            'rows' => $rows,
            'summary' => $summary,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return list<array{name: string, count: int, total: int}>
     */
    private function groupPayments(Collection $payments, callable $keyResolver): array
    {
        return $payments
            ->groupBy($keyResolver)
            ->map(fn (Collection $group, string $name): array => [
                'name' => $name,
                'count' => $group->count(),
                'total' => (int) $group->sum('amount'),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }
}
