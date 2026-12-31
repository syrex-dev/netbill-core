<?php

namespace App\Filament\Pages;

use App\Jobs\SyncCustomerToRouterJob;
use App\Models\Package;
use App\Models\Router;
use App\Models\Setting;
use App\Services\MikroTik\CustomerRouterSyncService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class RouterSyncPage extends Page
{
    protected string $view = 'filament.pages.router-sync-page';

    protected static ?string $slug = 'router-sync';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Sinkronisasi Router';

    protected static ?string $title = 'Sinkronisasi Pelanggan & Router MikroTik';

    protected static ?int $navigationSort = 3;

    public string $routerId = '';

    public string $activeTab = 'only_in_router';

    public int $defaultDueDay = 10;

    /** @var array<string, mixed>|null */
    public ?array $diffResult = null;

    /** @var list<string> */
    public array $selectedSecrets = [];

    /** @var array<string, string> */
    public array $packageOverrides = [];

    /** @var list<int> */
    public array $selectedCreateIds = [];

    /** @var list<int> */
    public array $selectedProfileIds = [];

    /** @var list<int> */
    public array $selectedStatusIds = [];

    public ?string $pendingPreview = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('routers.manage') ?? false;
    }

    public function mount(): void
    {
        $requestedId = request()->integer('router');
        if ($requestedId > 0 && Router::query()->whereKey($requestedId)->exists()) {
            $this->routerId = (string) $requestedId;

            return;
        }

        $first = Router::query()->where('is_active', true)->orderBy('id')->first()
            ?? Router::query()->orderBy('id')->first();

        $this->routerId = $first ? (string) $first->id : '';
    }

    public function updatedRouterId(): void
    {
        $this->resetComparison();
    }

    public function resetComparison(): void
    {
        $this->diffResult = null;
        $this->selectedSecrets = [];
        $this->packageOverrides = [];
        $this->selectedCreateIds = [];
        $this->selectedProfileIds = [];
        $this->selectedStatusIds = [];
        $this->pendingPreview = null;
    }

    public function compare(CustomerRouterSyncService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router) {
            Notification::make()->title('Pilih router terlebih dahulu')->warning()->send();

            return;
        }

        $this->resetComparison();
        $result = $service->diff($router);
        $this->diffResult = $result;

        if (! $result['success']) {
            Notification::make()
                ->title('Gagal membandingkan data')
                ->body($result['message'])
                ->danger()
                ->send();

            return;
        }

        foreach ($result['only_in_router'] as $secret) {
            $name = (string) $secret['name'];
            if (! empty($secret['suggested_package_id'])) {
                $this->packageOverrides[$name] = (string) $secret['suggested_package_id'];
            }
        }

        Notification::make()
            ->title('Perbandingan selesai')
            ->body('Cocok: '.$result['matched_count']
                .' · Hanya di router: '.count($result['only_in_router'])
                .' · Hanya di web: '.count($result['only_in_web'])
                .' · Beda profil: '.count($result['profile_mismatches'])
                .' · Beda status: '.count($result['status_mismatches']))
            ->success()
            ->send();
    }

    public function selectAllSecrets(): void
    {
        $this->selectedSecrets = collect($this->diffResult['only_in_router'] ?? [])
            ->pluck('name')
            ->map(fn ($v): string => (string) $v)
            ->values()
            ->all();
    }

    public function selectAllCreate(): void
    {
        $this->selectedCreateIds = collect($this->diffResult['only_in_web'] ?? [])
            ->pluck('customer_id')
            ->map(fn ($v): int => (int) $v)
            ->values()
            ->all();
    }

    public function selectAllManagedProfiles(): void
    {
        $this->selectedProfileIds = collect($this->diffResult['profile_mismatches'] ?? [])
            ->where('is_managed', true)
            ->pluck('customer_id')
            ->map(fn ($v): int => (int) $v)
            ->values()
            ->all();
    }

    public function selectAllManagedStatuses(): void
    {
        $this->selectedStatusIds = collect($this->diffResult['status_mismatches'] ?? [])
            ->where('is_managed', true)
            ->pluck('customer_id')
            ->map(fn ($v): int => (int) $v)
            ->values()
            ->all();
    }

    public function openPreview(string $action): void
    {
        abort_unless(static::canAccess(), 403);

        $count = match ($action) {
            'import' => count($this->selectedSecrets),
            'create' => count($this->selectedCreateIds),
            'update_profile' => count($this->selectedProfileIds),
            'status' => count($this->selectedStatusIds),
            default => 0,
        };

        if ($count === 0) {
            Notification::make()
                ->title('Belum ada item dipilih')
                ->warning()
                ->send();

            return;
        }

        $this->pendingPreview = $action;
    }

    public function cancelPreview(): void
    {
        $this->pendingPreview = null;
    }

    public function confirmImport(CustomerRouterSyncService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router || ! $this->diffResult) {
            return;
        }

        $dueDay = max(1, min(31, (int) $this->defaultDueDay));
        $allowedByName = collect($this->diffResult['only_in_router'] ?? [])->keyBy('name');
        $payload = [];

        foreach ($this->selectedSecrets as $username) {
            $row = $allowedByName->get($username);
            if (! $row) {
                continue;
            }

            $overridePkg = $this->packageOverrides[$username] ?? '';
            $packageId = $overridePkg !== ''
                ? (int) $overridePkg
                : (! empty($row['suggested_package_id']) ? (int) $row['suggested_package_id'] : null);

            $payload[] = [
                'username' => (string) $row['name'],
                'profile' => (string) $row['profile'],
                'name' => (string) $row['name'],
                'due_day' => $dueDay,
                'package_id' => $packageId,
            ];
        }

        $res = $service->importSecrets($router, $payload, $dueDay);
        $this->pendingPreview = null;
        $this->selectedSecrets = [];

        $body = "Dibuat: {$res['created']} pelanggan · Dilewati: {$res['skipped']}.";
        if (! empty($res['errors'])) {
            $body .= ' Error: '.implode(' | ', array_slice($res['errors'], 0, 3));
        }

        Notification::make()
            ->title('Impor PPPoE secret selesai')
            ->body($body)
            ->{empty($res['errors']) ? 'success' : 'warning'}()
            ->send();

        $this->diffResult = $service->diff($router);
    }

    public function confirmDispatchCreate(): void
    {
        abort_unless(static::canAccess(), 403);

        $allowedIds = collect($this->diffResult['only_in_web'] ?? [])->pluck('customer_id')->map(fn ($v): int => (int) $v)->all();
        $ids = array_values(array_intersect(array_map('intval', $this->selectedCreateIds), $allowedIds));

        foreach ($ids as $customerId) {
            SyncCustomerToRouterJob::dispatch($customerId, 'create', auth()->id());
        }

        $this->pendingPreview = null;
        $this->selectedCreateIds = [];

        Notification::make()
            ->title(count($ids).' perintah buat secret diantrekan')
            ->body('Password acak dibuat otomatis dan tidak dicatat di log; sesuaikan di Winbox bila diperlukan.')
            ->success()
            ->send();
    }

    public function confirmDispatchProfiles(): void
    {
        abort_unless(static::canAccess(), 403);

        $allowedManagedIds = collect($this->diffResult['profile_mismatches'] ?? [])
            ->where('is_managed', true)
            ->pluck('customer_id')
            ->map(fn ($v): int => (int) $v)
            ->all();

        $ids = array_values(array_intersect(array_map('intval', $this->selectedProfileIds), $allowedManagedIds));

        foreach ($ids as $customerId) {
            SyncCustomerToRouterJob::dispatch($customerId, 'update_profile', auth()->id());
        }

        $this->pendingPreview = null;
        $this->selectedProfileIds = [];

        Notification::make()
            ->title(count($ids).' perintah sinkronisasi profil diantrekan')
            ->body('Hanya secret berpenanda TantriCell yang diproses.')
            ->success()
            ->send();
    }

    public function confirmDispatchStatuses(): void
    {
        abort_unless(static::canAccess(), 403);

        $rowsById = collect($this->diffResult['status_mismatches'] ?? [])
            ->where('is_managed', true)
            ->keyBy(fn ($r): int => (int) $r['customer_id']);

        $count = 0;
        foreach (array_map('intval', $this->selectedStatusIds) as $customerId) {
            $row = $rowsById->get($customerId);
            if (! $row) {
                continue;
            }

            $action = str_starts_with((string) $row['expected_state'], 'Nonaktif') ? 'disable' : 'enable';
            SyncCustomerToRouterJob::dispatch($customerId, $action, auth()->id());
            $count++;
        }

        $this->pendingPreview = null;
        $this->selectedStatusIds = [];

        Notification::make()
            ->title("{$count} perintah sinkronisasi status diantrekan")
            ->body('Secret pelanggan berhenti hanya dinonaktifkan, tidak pernah dihapus.')
            ->success()
            ->send();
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
     * @return Collection<int, Package>
     */
    #[Computed]
    public function packages(): Collection
    {
        return Package::query()->where('is_active', true)->orderBy('speed_mbps')->get();
    }
}
