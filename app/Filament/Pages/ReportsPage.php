<?php

namespace App\Filament\Pages;

use App\Models\Area;
use App\Services\Reports\ReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class ReportsPage extends Page
{
    protected string $view = 'filament.pages.reports-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan & Laporan';

    protected static ?string $navigationLabel = 'Laporan Keuangan';

    protected static ?string $title = 'Laporan Keuangan & Operasional';

    protected static ?string $slug = 'reports';

    protected static ?int $navigationSort = 2;

    public string $activeTab = 'arrears';

    public string $month = '';

    public string $areaId = '';

    public string $depositFrom = '';

    public string $depositTo = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && (
            $user->can('reports.finance')
            || $user->can('reports.arrears')
            || $user->can('reports.own_deposit')
        );
    }

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
        $this->depositFrom = now()->startOfMonth()->toDateString();
        $this->depositTo = now()->toDateString();

        $user = auth()->user();
        if ($user?->can('reports.finance')) {
            $this->activeTab = 'profit_loss';
        } elseif ($user?->can('reports.arrears')) {
            $this->activeTab = 'arrears';
        } else {
            $this->activeTab = 'deposits';
        }
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function profitLossData(): array
    {
        return app(ReportService::class)->profitAndLoss($this->month ?: now()->format('Y-m'));
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function arrearsData(): array
    {
        return app(ReportService::class)->arrears($this->areaId !== '' ? (int) $this->areaId : null);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function revenueData(): array
    {
        return app(ReportService::class)->revenueByAreaAndPackage($this->month ?: now()->format('Y-m'));
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function depositsData(): array
    {
        return app(ReportService::class)->collectorDeposits(
            auth()->user(),
            $this->depositFrom ?: now()->startOfMonth()->toDateString(),
            $this->depositTo ?: now()->toDateString(),
        );
    }

    /**
     * @return Collection<int, Area>
     */
    #[Computed]
    public function areas(): Collection
    {
        return Area::query()->orderBy('name')->get();
    }
}
