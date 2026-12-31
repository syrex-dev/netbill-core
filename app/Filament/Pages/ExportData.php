<?php

namespace App\Filament\Pages;

use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Area;
use App\Models\Package;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class ExportData extends Page
{
    protected string $view = 'filament.pages.export-data';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static string|UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?string $navigationLabel = 'Ekspor Data';

    protected static ?string $title = 'Ekspor Data Excel';

    protected static ?int $navigationSort = 3;

    public string $customerStatus = '';

    public string $customerAreaId = '';

    public string $customerPackageId = '';

    public string $invoiceStatus = '';

    public string $invoicePeriod = '';

    public string $paymentMethod = '';

    public string $paymentFrom = '';

    public string $paymentTo = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('customers.view') ?? false;
    }

    #[Computed]
    public function customerExportUrl(): string
    {
        $params = array_filter([
            'status' => $this->customerStatus,
            'area_id' => $this->customerAreaId,
            'package_id' => $this->customerPackageId,
        ], fn (string $v): bool => $v !== '');

        return route('admin.downloads.export-customers', $params);
    }

    #[Computed]
    public function invoiceExportUrl(): string
    {
        $params = array_filter([
            'status' => $this->invoiceStatus,
            'period' => $this->invoicePeriod,
        ], fn (string $v): bool => $v !== '');

        return route('admin.downloads.export-invoices', $params);
    }

    #[Computed]
    public function paymentExportUrl(): string
    {
        $params = array_filter([
            'method' => $this->paymentMethod,
            'from' => $this->paymentFrom,
            'to' => $this->paymentTo,
        ], fn (string $v): bool => $v !== '');

        return route('admin.downloads.export-payments', $params);
    }

    /**
     * @return Collection<int, Area>
     */
    #[Computed]
    public function areas(): Collection
    {
        $user = auth()->user();
        $query = Area::query()->orderBy('name');

        if ($user && $user->isCollectorOnly()) {
            $query->whereIn('id', $user->assignedAreas()->pluck('areas.id'));
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function packages(): Collection
    {
        return Package::query()->orderBy('speed_mbps')->get();
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function statusOptions(): array
    {
        return CustomerStatus::options();
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function invoiceStatusOptions(): array
    {
        return InvoiceStatus::options();
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function paymentMethodOptions(): array
    {
        return PaymentMethod::options();
    }
}
