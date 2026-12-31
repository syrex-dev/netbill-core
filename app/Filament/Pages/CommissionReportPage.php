<?php

namespace App\Filament\Pages;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;
use App\Models\VoucherReseller;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use UnitEnum;

class CommissionReportPage extends Page
{
    protected string $view = 'filament.pages.commission-report-page';

    protected static ?string $slug = 'commissions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan & Laporan';

    protected static ?string $navigationLabel = 'Komisi Kolektor & Reseller';

    protected static ?string $title = 'Laporan Komisi Kolektor & Reseller';

    protected static ?int $navigationSort = 3;

    public string $fromDate = '';

    public string $toDate = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.finance') ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    /**
     * @return list<array{name: string, percent: int, count: int, collected: int, commission: int}>
     */
    #[Computed]
    public function collectorRows(): array
    {
        $from = $this->fromDate !== '' ? CarbonImmutable::parse($this->fromDate)->startOfDay() : null;
        $to = $this->toDate !== '' ? CarbonImmutable::parse($this->toDate)->endOfDay() : null;

        $collectors = User::role(UserRole::Collector->value)->orderBy('name')->get();
        $rows = [];

        foreach ($collectors as $col) {
            $query = Payment::query()
                ->where('received_by', $col->id)
                ->where('method', PaymentMethod::Cash->value)
                ->whereNull('voided_at')
                ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('paid_at', '<=', $to));

            $count = (clone $query)->count();
            $collected = (int) (clone $query)->sum('amount');
            $percent = max(0, min(100, (int) $col->commission_percent));
            $commission = (int) round($collected * ($percent / 100));

            $rows[] = [
                'name' => $col->name,
                'percent' => $percent,
                'count' => $count,
                'collected' => $collected,
                'commission' => $commission,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{name: string, sold: int, retail: int, reseller_due: int, commission: int}>
     */
    #[Computed]
    public function resellerRows(): array
    {
        $from = $this->fromDate !== '' ? CarbonImmutable::parse($this->fromDate)->startOfDay() : null;
        $to = $this->toDate !== '' ? CarbonImmutable::parse($this->toDate)->endOfDay() : null;

        return VoucherReseller::query()
            ->withCount([
                'vouchers as sold_count' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to)),
            ])
            ->withSum([
                'vouchers as retail_total' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to)),
            ], 'price')
            ->withSum([
                'vouchers as reseller_total' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to)),
            ], 'reseller_price')
            ->orderBy('name')
            ->get()
            ->map(function (VoucherReseller $r): array {
                $retail = (int) ($r->retail_total ?? 0);
                $due = (int) ($r->reseller_total ?? 0);

                return [
                    'name' => $r->name,
                    'sold' => (int) $r->sold_count,
                    'retail' => $retail,
                    'reseller_due' => $due,
                    'commission' => max(0, $retail - $due),
                ];
            })
            ->all();
    }
}
