<?php

namespace App\Filament\Pages;

use App\Contracts\RouterGateway;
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use UnitEnum;

class RouterMonitoringPage extends Page
{
    protected string $view = 'filament.pages.router-monitoring-page';

    protected static ?string $slug = 'router-monitoring';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Monitoring Router';

    protected static ?string $title = 'Monitoring Router & Pelanggan';

    protected static ?int $navigationSort = 6;

    public string $routerId = '';

    public string $selectedInterface = '';

    public string $activeTab = 'interfaces';

    /** Interval auto-refresh (0 = dijeda, 5 / 10 / 30 detik) — hanya aktif saat halaman & tab terlihat. */
    public int $pollInterval = 10;

    public string $searchQuery = '';

    public string $logTopicFilter = 'all';

    public string $pingTarget = '8.8.8.8';

    public int $pingCount = 4;

    /** @var array<string, mixed>|null */
    public ?array $pingResult = null;

    public ?string $liveUpdatedAt = null;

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
        $this->liveUpdatedAt = now()->format('H:i:s');
    }

    public function updatedRouterId(): void
    {
        $this->selectedInterface = '';
        $this->pingResult = null;
        $this->autoSelectInterface();
    }

    public function updatedActiveTab(): void
    {
        $this->searchQuery = '';
    }

    public function refreshLive(): void
    {
        if (! $this->currentRouter) {
            return;
        }

        $this->liveUpdatedAt = now()->format('H:i:s');
    }

    public function pollNow(RouterMonitoringService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router) {
            Notification::make()->title('Pilih router terlebih dahulu')->warning()->send();

            return;
        }

        $this->flushLiveCache($router->id);
        $res = $service->pollRouter($router);
        $this->autoSelectInterface();
        $this->liveUpdatedAt = now()->format('H:i:s');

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

    public function runPing(RouterGateway $gateway): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router) {
            return;
        }

        $rateKey = 'router-ping:'.(auth()->id() ?? 'guest');
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            Notification::make()
                ->title('Terlalu banyak permintaan ping')
                ->body('Tunggu sebentar sebelum menjalankan ping kembali agar CPU router tetap ringan.')
                ->warning()
                ->send();

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $this->pingResult = $gateway->pingFromRouter($router, trim($this->pingTarget), max(1, min(5, $this->pingCount)));
    }

    public function quickPing(string $target, RouterGateway $gateway): void
    {
        abort_unless(static::canAccess(), 403);

        $this->pingTarget = trim($target);
        $this->pingCount = 4;
        $this->activeTab = 'ping';
        $this->runPing($gateway);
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
     * @return array<string, mixed>
     */
    #[Computed]
    public function liveOverview(): array
    {
        $router = $this->currentRouter;
        if (! $router) {
            return ['system' => [], 'health' => [], 'error' => null];
        }

        return Cache::remember("mon_live:{$router->id}:overview", 4, function () use ($router): array {
            $gateway = app(RouterGateway::class);
            $sys = $gateway->getSystemInfo($router);
            $health = $sys['success'] ? $gateway->getSystemHealth($router) : ['data' => []];

            return [
                'system' => $sys['data'] ?? [],
                'health' => $health['data'] ?? [],
                'error' => $sys['success'] ? null : $sys['message'],
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function liveInterfaces(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'interfaces') {
            return [];
        }

        return Cache::remember("mon_live:{$router->id}:interfaces", 4, function () use ($router): array {
            $res = app(RouterGateway::class)->getInterfaces($router);

            return $res['success'] ? ($res['data'] ?? []) : [];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function livePppRows(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'ppp') {
            return [];
        }

        $data = Cache::remember("mon_live:{$router->id}:ppp", 4, function () use ($router): array {
            $gateway = app(RouterGateway::class);
            $secrets = $gateway->getPppoeSecrets($router);
            $active = $gateway->getActiveSessions($router);

            return [
                'secrets' => $secrets['success'] ? ($secrets['data'] ?? []) : [],
                'active' => $active['success'] ? ($active['data'] ?? []) : [],
            ];
        });

        $activeByName = collect($data['active'])->keyBy('name');
        $customersByPppoe = Customer::query()
            ->whereNotNull('pppoe_username')
            ->where('pppoe_username', '!=', '')
            ->get(['id', 'code', 'name', 'pppoe_username'])
            ->keyBy('pppoe_username');

        $rows = [];
        $seen = [];

        foreach ($data['secrets'] as $sec) {
            $name = (string) ($sec['name'] ?? '');
            $seen[$name] = true;
            $sess = $activeByName->get($name);
            $cust = $customersByPppoe->get($name);

            $rows[] = [
                'username' => $name,
                'customer_id' => $cust?->id,
                'customer_name' => $cust?->name,
                'customer_code' => $cust?->code,
                'profile' => (string) ($sec['profile'] ?? '-'),
                'online' => $sess !== null,
                'disabled' => (bool) ($sec['disabled'] ?? false),
                'ip' => (string) ($sess['address'] ?? '-'),
                'uptime' => (string) ($sess['uptime'] ?? '-'),
                'last_logged_out' => (string) ($sec['last_logged_out'] ?? '-'),
            ];
        }

        foreach ($data['active'] as $sess) {
            $name = (string) ($sess['name'] ?? '');
            if (isset($seen[$name])) {
                continue;
            }
            $cust = $customersByPppoe->get($name);
            $rows[] = [
                'username' => $name,
                'customer_id' => $cust?->id,
                'customer_name' => $cust?->name,
                'customer_code' => $cust?->code,
                'profile' => '-',
                'online' => true,
                'disabled' => false,
                'ip' => (string) ($sess['address'] ?? '-'),
                'uptime' => (string) ($sess['uptime'] ?? '-'),
                'last_logged_out' => '-',
            ];
        }

        $q = mb_strtolower(trim($this->searchQuery));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, fn (array $r): bool => str_contains(mb_strtolower($r['username']), $q)
                || str_contains(mb_strtolower((string) $r['customer_name']), $q)
                || str_contains(mb_strtolower($r['ip']), $q)));
        }

        usort($rows, fn (array $a, array $b): int => ($b['online'] <=> $a['online']) ?: strcmp($a['username'], $b['username']));

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function liveQueues(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'queues') {
            return [];
        }

        $rows = Cache::remember("mon_live:{$router->id}:queues", 4, function () use ($router): array {
            $res = app(RouterGateway::class)->getSimpleQueues($router);

            return $res['success'] ? ($res['data'] ?? []) : [];
        });

        $customers = Customer::query()->whereNotNull('pppoe_username')->pluck('name', 'pppoe_username');
        $rows = array_map(function (array $row) use ($customers): array {
            $cleanName = trim((string) $row['name'], '<> ');
            $cleanName = preg_replace('/^pppoe-/', '', $cleanName) ?? $cleanName;
            $row['customer_name'] = $customers->get($cleanName) ?? $customers->get($row['name']);

            return $row;
        }, $rows);

        $q = mb_strtolower(trim($this->searchQuery));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, fn (array $r): bool => str_contains(mb_strtolower((string) $r['name']), $q)
                || str_contains(mb_strtolower((string) ($r['customer_name'] ?? '')), $q)
                || str_contains(mb_strtolower((string) $r['target']), $q)));
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function liveHotspotActive(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'hotspot') {
            return [];
        }

        return Cache::remember("mon_live:{$router->id}:hotspot", 4, function () use ($router): array {
            $res = app(RouterGateway::class)->getHotspotActive($router);

            return $res['success'] ? ($res['data'] ?? []) : [];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function liveDhcpLeases(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'dhcp') {
            return [];
        }

        $rows = Cache::remember("mon_live:{$router->id}:dhcp", 4, function () use ($router): array {
            $res = app(RouterGateway::class)->getDhcpLeases($router);

            return $res['success'] ? ($res['data'] ?? []) : [];
        });

        $q = mb_strtolower(trim($this->searchQuery));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, fn (array $r): bool => str_contains(mb_strtolower((string) $r['address']), $q)
                || str_contains(mb_strtolower((string) $r['host_name']), $q)
                || str_contains(mb_strtolower((string) $r['mac_address']), $q)
                || str_contains(mb_strtolower((string) $r['comment']), $q)));
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function liveNetwatch(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'netwatch') {
            return [];
        }

        return Cache::remember("mon_live:{$router->id}:netwatch", 4, function () use ($router): array {
            $res = app(RouterGateway::class)->getNetwatch($router);

            return $res['success'] ? ($res['data'] ?? []) : [];
        });
    }

    /**
     * @return list<array{time: string, topics: string, message: string}>
     */
    #[Computed]
    public function liveRouterLogs(): array
    {
        $router = $this->currentRouter;
        if (! $router || $this->activeTab !== 'logs') {
            return [];
        }

        $rows = Cache::remember("mon_live:{$router->id}:logs", 4, function () use ($router): array {
            $res = app(RouterGateway::class)->getRouterLogs($router, 100);

            return $res['success'] ? ($res['data'] ?? []) : [];
        });

        $topic = mb_strtolower($this->logTopicFilter);
        if ($topic !== 'all') {
            $rows = array_values(array_filter($rows, fn (array $r): bool => str_contains(mb_strtolower($r['topics']), $topic)));
        }

        $q = mb_strtolower(trim($this->searchQuery));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, fn (array $r): bool => str_contains(mb_strtolower($r['message']), $q)
                || str_contains(mb_strtolower($r['topics']), $q)));
        }

        return $rows;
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
     * @return array{points: list<array{label: string, rx_mbps: float, tx_mbps: float}>, max_mbps: float, peak_mbps: float, latest_rx: float, latest_tx: float, rx_path: string, tx_path: string, rx_area: string, tx_area: string}
     */
    #[Computed]
    public function trafficChart(): array
    {
        $empty = [
            'points' => [],
            'max_mbps' => 1.0,
            'peak_mbps' => 0.0,
            'latest_rx' => 0.0,
            'latest_tx' => 0.0,
            'rx_path' => '',
            'tx_path' => '',
            'rx_area' => '',
            'tx_area' => '',
        ];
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
        $baseY = $padY + $plotH;

        $rxCoords = [];
        $txCoords = [];
        $firstX = $count > 1 ? $padX : $width / 2;
        $lastX = $count > 1 ? $padX + $plotW : $width / 2;

        foreach ($points as $i => $pt) {
            $x = $count > 1 ? $padX + ($i / ($count - 1)) * $plotW : $width / 2;
            $ry = $padY + $plotH - (($pt['rx_mbps'] / $scaleMax) * $plotH);
            $ty = $padY + $plotH - (($pt['tx_mbps'] / $scaleMax) * $plotH);
            $rxCoords[] = round($x, 1).','.round($ry, 1);
            $txCoords[] = round($x, 1).','.round($ty, 1);
        }

        $last = $points[$count - 1];

        return [
            'points' => $points,
            'max_mbps' => round($scaleMax, 2),
            'peak_mbps' => round($maxMbps, 2),
            'latest_rx' => $last['rx_mbps'],
            'latest_tx' => $last['tx_mbps'],
            'rx_path' => implode(' ', $rxCoords),
            'tx_path' => implode(' ', $txCoords),
            'rx_area' => round($firstX, 1).",{$baseY} ".implode(' ', $rxCoords).' '.round($lastX, 1).",{$baseY}",
            'tx_area' => round($firstX, 1).",{$baseY} ".implode(' ', $txCoords).' '.round($lastX, 1).",{$baseY}",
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

    private function flushLiveCache(int $routerId): void
    {
        foreach (['overview', 'interfaces', 'ppp', 'queues', 'hotspot', 'dhcp', 'netwatch', 'logs'] as $key) {
            Cache::forget("mon_live:{$routerId}:{$key}");
        }
    }
}
