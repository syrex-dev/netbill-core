<?php

namespace App\Filament\Pages;

use App\Models\Customer;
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

class MatchSecretsPage extends Page
{
    protected string $view = 'filament.pages.match-secrets-page';

    protected static ?string $slug = 'match-secrets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Cocokkan Secret';

    protected static ?string $title = 'Cocokkan Secret PPPoE & Pelanggan';

    protected static ?int $navigationSort = 5;

    public string $routerId = '';

    public string $activeTab = 'secrets';

    public string $searchSecret = '';

    public string $secretFilter = 'all';

    public string $searchCustomer = '';

    /** @var array<string, mixed>|null */
    public ?array $overview = null;

    /** @var array<string, string> Mapping secret_name => customer_id pilihan manual */
    public array $selectedCustomerForSecret = [];

    /** @var array<int, string> Mapping customer_id => secret_name pilihan manual */
    public array $selectedSecretForCustomer = [];

    /** @var array{customer_id: int, customer_name: string, customer_code: string, secret_name: string, secret_profile: string, secret_comment: string, is_managed: bool, is_online: bool, last_logged_out: string}|null */
    public ?array $pendingLink = null;

    /** @var array{username: string, profile: string, name: string, phone: string, address: string, package_id: string, due_day: int}|null */
    public ?array $newCustomerForm = null;

    public static function canAccess(): bool
    {
        return \Illuminate\Support\Facades\Auth::user()?->can('routers.manage') ?? false;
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

        if ($this->routerId !== '') {
            $this->loadOverview(app(CustomerRouterSyncService::class), notify: false);
        }
    }

    public function updatedRouterId(): void
    {
        $this->pendingLink = null;
        $this->newCustomerForm = null;
        $this->selectedCustomerForSecret = [];
        $this->selectedSecretForCustomer = [];
        $this->loadOverview(app(CustomerRouterSyncService::class), notify: false);
    }

    public function loadOverview(CustomerRouterSyncService $service, bool $notify = true): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router) {
            $this->overview = null;

            return;
        }

        $result = $service->matchingOverview($router);
        $this->overview = $result;

        if (! $notify) {
            return;
        }

        if (! $result['success']) {
            Notification::make()
                ->title('Gagal membaca data secret dari router')
                ->body($result['message'])
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Daftar secret & pelanggan diperbarui')
            ->body('Terhubung: '.$result['linked_count']
                .' · Secret belum terhubung: '.count($result['unlinked_secrets'])
                .' · Pelanggan tanpa secret: '.count($result['unlinked_customers']))
            ->success()
            ->send();
    }

    public function requestLink(int $customerId, string $secretName): void
    {
        abort_unless(static::canAccess(), 403);

        $customer = Customer::query()->find($customerId);
        $secret = collect($this->overview['unlinked_secrets'] ?? [])->firstWhere('name', $secretName);

        if (! $customer || ! $secret) {
            Notification::make()
                ->title('Data pelanggan atau secret tidak ditemukan')
                ->body('Muat ulang daftar terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $this->pendingLink = [
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_code' => $customer->code,
            'secret_name' => (string) $secret['name'],
            'secret_profile' => (string) ($secret['profile'] ?? '-'),
            'secret_comment' => (string) ($secret['comment'] ?? ''),
            'is_managed' => (bool) ($secret['is_managed'] ?? false),
            'is_online' => (bool) ($secret['is_online'] ?? false),
            'last_logged_out' => (string) ($secret['last_logged_out'] ?? ''),
        ];
    }

    public function requestManualLinkFromSecret(string $secretName): void
    {
        $customerId = (int) ($this->selectedCustomerForSecret[$secretName] ?? 0);
        if ($customerId <= 0) {
            Notification::make()->title('Pilih pelanggan terlebih dahulu')->warning()->send();

            return;
        }

        $this->requestLink($customerId, $secretName);
    }

    public function requestManualLinkFromCustomer(int $customerId): void
    {
        $secretName = trim((string) ($this->selectedSecretForCustomer[$customerId] ?? ''));
        if ($secretName === '') {
            Notification::make()->title('Pilih secret PPPoE terlebih dahulu')->warning()->send();

            return;
        }

        $this->requestLink($customerId, $secretName);
    }

    public function cancelPendingLink(): void
    {
        $this->pendingLink = null;
    }

    public function confirmLink(CustomerRouterSyncService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router || ! $this->pendingLink) {
            return;
        }

        $customer = Customer::query()->find($this->pendingLink['customer_id']);
        if (! $customer) {
            $this->pendingLink = null;

            return;
        }

        $liveSecret = collect($this->overview['unlinked_secrets'] ?? [])
            ->firstWhere('name', $this->pendingLink['secret_name']);

        $res = $service->linkSecret(
            customer: $customer,
            router: $router,
            username: $this->pendingLink['secret_name'],
            liveStatus: is_array($liveSecret) ? $liveSecret : null,
        );

        $this->pendingLink = null;

        Notification::make()
            ->title($res['success'] ? 'Secret berhasil dihubungkan' : 'Gagal menghubungkan secret')
            ->body($res['message'])
            ->{$res['success'] ? 'success' : 'danger'}()
            ->send();

        if ($res['success']) {
            $this->selectedCustomerForSecret = [];
            $this->selectedSecretForCustomer = [];
            $this->loadOverview($service, notify: false);
        }
    }

    public function openNewCustomerModal(string $secretName): void
    {
        abort_unless(static::canAccess(), 403);

        $secret = collect($this->overview['unlinked_secrets'] ?? [])->firstWhere('name', $secretName);
        if (! $secret) {
            Notification::make()->title('Secret tidak ditemukan')->warning()->send();

            return;
        }

        $suggestedPkg = ! empty($secret['suggested_package_id'])
            ? (string) $secret['suggested_package_id']
            : (string) ($this->packages->first()?->id ?? '');

        $this->newCustomerForm = [
            'username' => (string) $secret['name'],
            'profile' => (string) ($secret['profile'] ?? '-'),
            'name' => (string) $secret['name'],
            'phone' => '628000000000',
            'address' => "Router {$this->currentRouter()?->name}",
            'package_id' => $suggestedPkg,
            'due_day' => 10,
        ];
    }

    public function cancelNewCustomerModal(): void
    {
        $this->newCustomerForm = null;
    }

    public function confirmCreateCustomerFromSecret(CustomerRouterSyncService $service): void
    {
        abort_unless(static::canAccess(), 403);

        $router = $this->currentRouter();
        if (! $router || ! $this->newCustomerForm) {
            return;
        }

        $form = $this->newCustomerForm;
        $res = $service->importSecrets($router, [[
            'username' => (string) $form['username'],
            'profile' => (string) $form['profile'],
            'name' => trim((string) $form['name']) ?: (string) $form['username'],
            'phone' => trim((string) $form['phone']) ?: '628000000000',
            'address' => trim((string) $form['address']) ?: "Router {$router->name}",
            'package_id' => ! empty($form['package_id']) ? (int) $form['package_id'] : null,
            'due_day' => max(1, min(31, (int) $form['due_day'])),
        ]], max(1, min(31, (int) $form['due_day'])));

        $this->newCustomerForm = null;

        if ($res['created'] > 0) {
            Notification::make()
                ->title("Pelanggan baru dibuat dari secret '{$form['username']}'")
                ->body('Router tidak diubah. Lengkapi nomor WA & alamat bila perlu.')
                ->success()
                ->send();
            $this->loadOverview($service, notify: false);
        } else {
            $err = ! empty($res['errors']) ? implode(' | ', $res['errors']) : 'Secret sudah terdaftar atau dilewati.';
            Notification::make()
                ->title('Gagal membuat pelanggan dari secret')
                ->body($err)
                ->warning()
                ->send();
        }
    }

    #[Computed]
    public function filteredSecrets(): array
    {
        $rows = $this->overview['unlinked_secrets'] ?? [];

        if ($this->secretFilter === 'suggested') {
            $rows = array_filter($rows, fn (array $row): bool => ! empty($row['suggestions']));
        } elseif ($this->secretFilter === 'online') {
            $rows = array_filter($rows, fn (array $row): bool => (bool) ($row['is_online'] ?? false));
        } elseif ($this->secretFilter === 'offline') {
            $rows = array_filter($rows, fn (array $row): bool => ! ($row['is_online'] ?? false));
        } elseif ($this->secretFilter === 'manual') {
            $rows = array_filter($rows, fn (array $row): bool => ! ($row['is_managed'] ?? false));
        }

        $q = mb_strtolower(trim($this->searchSecret));
        if ($q === '') {
            return array_values($rows);
        }

        return array_values(array_filter($rows, function (array $row) use ($q): bool {
            return str_contains(mb_strtolower((string) $row['name']), $q)
                || str_contains(mb_strtolower((string) $row['profile']), $q)
                || str_contains(mb_strtolower((string) $row['comment']), $q);
        }));
    }

    #[Computed]
    public function filteredCustomers(): array
    {
        $rows = $this->overview['unlinked_customers'] ?? [];
        $q = mb_strtolower(trim($this->searchCustomer));
        if ($q === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($q): bool {
            return str_contains(mb_strtolower((string) $row['name']), $q)
                || str_contains(mb_strtolower((string) $row['code']), $q)
                || str_contains(mb_strtolower((string) $row['area']), $q);
        }));
    }

    #[Computed]
    public function suggestionCount(): int
    {
        $count = 0;
        foreach (($this->overview['unlinked_secrets'] ?? []) as $row) {
            if (! empty($row['suggestions'])) {
                $count++;
            }
        }

        return $count;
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
