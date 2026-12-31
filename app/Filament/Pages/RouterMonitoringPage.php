<?php

namespace App\Filament\Pages;

use App\Models\Customer;
use App\Models\CustomerSessionEvent;
use App\Models\CustomerTrafficSample;
use App\Models\Router;
use App\Models\RouterAlert;
use App\Models\RouterBackup;
use App\Models\RouterTrafficSample;
use App\Models\Setting;
use App\Services\MikroTik\RouterMonitoringService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class RouterMonitoringPage extends Page
{
    protected string $view = 'filament.pages.router-monitoring-page';

    protected static ?string $slug = 'router-monitoring';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Monitoring Jaringan';

    protected static ?string $title = 'Monitoring Router & Pelanggan';

    protected static ?int $navigationSort = 4;

    public string $routerId = '';

    public string $selectedInterface = '';

    public string $activeTab = 'customers';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('routers.manage') ?? false;
    }

    public function mount(): void
    {
        $requestedId = request()->integer('router');
        if ($requestedId > 0 && Router::query()->whereKey($requestedId)->exists()) {
            $this->routerId = (string) $requestedId;
        } else {
            $first = Router::query()->where('is_active', true)->orderBy('id')->first()
                ?? Router::query()->orderBy('id')->first();
            $this->routerId = $first ? (string) $first->id : '';
        }

        $this->autoSelectInterface();
    }

    public function updatedRouterId(): void
    {
        $this->selectedInterface = '';
        $this->autoSelectInterface();
    }

    public function pollNow(RouterMonitoringService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router) {
            Notification::make()->title('Pilih router terlebih dahulu')->warning()->send();

            return;
        }

        $res = $service->pollRouter($router);
        $this->autoSelectInterface();

        Notification::make()
            ->title($res['success'] ? 'Snapshot monitoring diperbarui' : 'Router offline / gagal dibaca')
            ->body($res['message'])
            ->{$res['success'] ? 'success' : 'danger'}()
            ->send();
    }

    public function backupNow(RouterMonitoringService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router) {
            Notification::make()->title('Pilih router terlebih dahulu')->warning()->send();

            return;
        }

        $backup = $service->backupRouter($router, auth()->user());

        if ($backup->status === 'success') {
            Notification::make()
                ->title('Backup terenkripsi berhasil disimpan')
                ->body("{$backup->filename} (".number_format($backup->size_bytes).' byte, disk privat).')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Backup gagal')
                ->body((string) $backup->error_message)
                ->danger()
                ->send();
        }
    }

    #[Computed]
    public function routers(): Collection
    {
        return Router::query()->orderBy('name')->get();
    }

    #[Computed]
    public function currentRouter(): ?Router
    {
        if ($this->routerId === '') {
            return null;
        }

        return Router::query()->find((int) $this->routerId);
    }

    #[Computed]
    public function isSimulationMode(): bool
    {
        return (bool) Setting::getValue('mikrotik.simulation_mode', (bool) env('MIKROTIK_SIMULATION_MODE', true));
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function availableInterfaces(): array
    {
        if (! $this->currentRouter) {
            return [];
        }

        return RouterTrafficSample::query()
            ->where('router_id', $this->currentRouter->id)
            ->distinct()
            ->orderBy('interface_name')
            ->pluck('interface_name')
            ->all();
    }

    /**
     * @return array{points: list<array{label: string, rx_mbps: float, tx_mbps: float}>, max_mbps: float, rx_path: string, tx_path: string}
     */
    #[Computed]
    public function trafficChart(): array
    {
        $empty = ['points' => [], 'max_mbps' => 1.0, 'rx_path' => '', 'tx_path' => ''];
        if (! $this->currentRouter || $this->selectedInterface === '') {
            return $empty;
        }

        $samples = RouterTrafficSample::query()
            ->where('router_id', $this->currentRouter->id)
            ->where('interface_name', $this->selectedInterface)
            ->orderByDesc('sampled_at')
            ->orderByDesc('id')
            ->limit(24)
            ->get()
            ->reverse()
            ->values();

        if ($samples->isEmpty()) {
            return $empty;
        }

        $points = [];
        $maxMbps = 0.0;
        foreach ($samples as $sample) {
            $rxMbps = round($sample->rx_bps / 1_000_000, 2);
            $txMbps = round($sample->tx_bps / 1_000_000, 2);
            $maxMbps = max($maxMbps, $rxMbps, $txMbps);
            $points[] = [
                'label' => $sample->sampled_at->format('H:i'),
                'rx_mbps' => $rxMbps,
                'tx_mbps' => $txMbps,
            ];
        }

        $scaleMax = max(1.0, $maxMbps * 1.15);
        $count = count($points);
        $width = 720;
        $height = 180;
        $padX = 16;
        $padY = 16;
        $plotW = $width - ($padX * 2);
        $plotH = $height - ($padY * 2);

        $rxCoords = [];
        $txCoords = [];
        foreach ($points as $i => $pt) {
            $x = $count > 1 ? $padX + ($i / ($count - 1)) * $plotW : $width / 2;
            $ry = $padY + $plotH - (($pt['rx_mbps'] / $scaleMax) * $plotH);
            $ty = $padY + $plotH - (($pt['tx_mbps'] / $scaleMax) * $plotH);
            $rxCoords[] = round($x, 1).','.round($ry, 1);
            $txCoords[] = round($x, 1).','.round($ty, 1);
        }

        return [
            'points' => $points,
            'max_mbps' => round($scaleMax, 2),
            'rx_path' => implode(' ', $rxCoords),
            'tx_path' => implode(' ', $txCoords),
        ];
    }

    /**
     * @return array{online: int, offline: int, disconnects_today: int}
     */
    #[Computed]
    public function summary(): array
    {
        if (! $this->currentRouter) {
            return ['online' => 0, 'offline' => 0, 'disconnects_today' => 0];
        }

        $rid = $this->currentRouter->id;
        $base = Customer::query()
            ->where(fn ($q) => $q->where('router_id', $rid)->orWhereNull('router_id'))
            ->whereNotNull('pppoe_username')
            ->where('pppoe_username', '!=', '');

        $online = (clone $base)->where('is_online', true)->count();
        $offline = (clone $base)->where('is_online', false)->count();
        $disconnectsToday = CustomerSessionEvent::query()
            ->where('router_id', $rid)
            ->where('event', 'disconnected')
            ->whereDate('occurred_at', today())
            ->count();

        return ['online' => $online, 'offline' => $offline, 'disconnects_today' => $disconnectsToday];
    }

    #[Computed]
    public function customers(): Collection
    {
        if (! $this->currentRouter) {
            return new Collection;
        }

        $rid = $this->currentRouter->id;
        $usage = CustomerTrafficSample::query()
            ->selectRaw('customer_id, COALESCE(SUM(rx_delta_bytes), 0) as rx_total, COALESCE(SUM(tx_delta_bytes), 0) as tx_total')
            ->where('router_id', $rid)
            ->where('sampled_at', '>=', now()->subDays(30))
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        return Customer::query()
            ->with('package')
            ->where(fn ($q) => $q->where('router_id', $rid)->orWhereNull('router_id'))
            ->whereNotNull('pppoe_username')
            ->where('pppoe_username', '!=', '')
            ->orderByDesc('is_online')
            ->orderBy('name')
            ->limit(100)
            ->get()
            ->each(function (Customer $c) use ($usage): void {
                $row = $usage->get($c->id);
                $c->setAttribute('usage_rx_bytes', (int) ($row?->rx_total ?? 0));
                $c->setAttribute('usage_tx_bytes', (int) ($row?->tx_total ?? 0));
            });
    }

    #[Computed]
    public function sessionEvents(): Collection
    {
        if (! $this->currentRouter) {
            return new Collection;
        }

        return CustomerSessionEvent::query()
            ->with('customer')
            ->where('router_id', $this->currentRouter->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    #[Computed]
    public function alerts(): Collection
    {
        if (! $this->currentRouter) {
            return new Collection;
        }

        return RouterAlert::query()
            ->where('router_id', $this->currentRouter->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    #[Computed]
    public function backups(): Collection
    {
        if (! $this->currentRouter) {
            return new Collection;
        }

        return RouterBackup::query()
            ->with('creator')
            ->where('router_id', $this->currentRouter->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();
    }

    public function formatBytes(int|float|null $bytes): string
    {
        $bytes = (float) ($bytes ?? 0);
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return (int) $bytes.' B';
    }

    private function autoSelectInterface(): void
    {
        $ifaces = $this->availableInterfaces();
        if ($this->selectedInterface === '' || ! in_array($this->selectedInterface, $ifaces, true)) {
            $this->selectedInterface = $ifaces[0] ?? '';
        }
    }
}
