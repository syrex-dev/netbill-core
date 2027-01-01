<?php

namespace App\Filament\Pages;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;
use App\Models\VoucherReseller;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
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

    // Modal cepat atur komisi langsung di halaman laporan (Rupiah atau %)
    public ?int $editingCollectorId = null;

    public string $editingCollectorName = '';

    public string $editCommissionType = 'fixed_per_tx';

    public int $editFixedAmount = 0;

    public int $editPercent = 0;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->can('reports.finance') ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function openCommissionModal(int $collectorId): void
    {
        abort_unless(static::canAccess(), 403);

        $collector = User::query()->find($collectorId);
        if (! $collector) {
            return;
        }

        $this->editingCollectorId = $collector->id;
        $this->editingCollectorName = $collector->name;
        $this->editCommissionType = (string) ($collector->commission_type ?: 'fixed_per_tx');
        $this->editFixedAmount = max(0, (int) $collector->commission_fixed_amount);
        $this->editPercent = max(0, min(50, (int) $collector->commission_percent));
    }

    public function closeCommissionModal(): void
    {
        $this->editingCollectorId = null;
        $this->editingCollectorName = '';
    }

    public function applyQuickAmount(int $amount): void
    {
        $this->editFixedAmount = max(0, $amount);
    }

    public function saveCommission(): void
    {
        abort_unless(static::canAccess(), 403);

        if (! $this->editingCollectorId) {
            return;
        }

        $this->validate([
            'editCommissionType' => ['required', 'in:fixed_per_tx,fixed_monthly,percent'],
            'editFixedAmount' => ['required', 'integer', 'min:0', 'max:50000000'],
            'editPercent' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $collector = User::query()->find($this->editingCollectorId);
        if (! $collector) {
            $this->closeCommissionModal();

            return;
        }

        $collector->update([
            'commission_type' => $this->editCommissionType,
            'commission_fixed_amount' => (int) $this->editFixedAmount,
            'commission_percent' => (int) $this->editPercent,
        ]);

        $label = $collector->fresh()->commissionRateLabel();
        $name = $collector->name;
        $this->closeCommissionModal();

        Notification::make()
            ->title("Komisi {$name} diperbarui")
            ->body("Tarif aktif: {$label}.")
            ->success()
            ->send();
    }

    /**
     * @return list<array{id: int, name: string, type: string, rate_label: string, percent: int, count: int, collected: int, commission: int}>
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
            $commission = $col->calculateCollectorCommission($collected, $count);

            $rows[] = [
                'id' => $col->id,
                'name' => $col->name,
                'type' => (string) ($col->commission_type ?: 'fixed_per_tx'),
                'rate_label' => $col->commissionRateLabel(),
                'percent' => max(0, min(100, (int) $col->commission_percent)),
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
