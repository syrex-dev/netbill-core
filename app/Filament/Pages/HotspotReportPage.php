<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Services\Hotspot\HotspotVoucherService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use UnitEnum;

class HotspotReportPage extends Page
{
    protected string $view = 'filament.pages.hotspot-report-page';

    protected static ?string $slug = 'hotspot-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Hotspot & Voucher';

    protected static ?string $navigationLabel = 'Laporan Voucher';

    protected static ?string $title = 'Laporan Penjualan Voucher Hotspot';

    protected static ?int $navigationSort = 5;

    public string $fromDate = '';

    public string $toDate = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function report(): array
    {
        $from = $this->fromDate !== '' ? CarbonImmutable::parse($this->fromDate) : null;
        $to = $this->toDate !== '' ? CarbonImmutable::parse($this->toDate) : null;

        return app(HotspotVoucherService::class)->salesReport($from, $to);
    }
}
