<?php

namespace App\Services\MikroTik;

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Str;

class CustomerRouterSyncService
{
    public function __construct(
        private readonly RouterGateway $gateway,
    ) {}

    /**
     * Bandingkan PPPoE secret di router vs data pelanggan di web (mendeteksi perubahan dari Winbox).
     *
     * @return array{
     *     success: bool,
     *     simulated: bool,
     *     message: string,
     *     only_in_router: list<array<string, mixed>>,
     *     only_in_web: list<array<string, mixed>>,
     *     profile_mismatches: list<array<string, mixed>>,
     *     status_mismatches: list<array<string, mixed>>,
     *     matched_count: int
     * }
     */
    public function diff(Router $router): array
    {
        $secretsRes = $this->gateway->getPppoeSecrets($router);
        if (! $secretsRes['success']) {
            return [
                'success' => false,
                'simulated' => $secretsRes['simulated'],
                'message' => $secretsRes['message'],
                'only_in_router' => [],
                'only_in_web' => [],
                'profile_mismatches' => [],
                'status_mismatches' => [],
                'matched_count' => 0,
            ];
        }

        $secretsByName = [];
        foreach ($secretsRes['data'] as $secret) {
            $name = trim((string) ($secret['name'] ?? ''));
            if ($name !== '') {
                $secretsByName[$name] = $secret;
            }
        }

        $packagesByProfile = Package::query()->get()->keyBy('pppoe_profile');
        $isolationProfile = (string) ($router->isolation_profile ?: Setting::getValue('mikrotik.isolation_profile', 'isolir'));
        $prefix = (string) ($router->managed_comment_prefix ?: 'TantriCell');

        $customers = Customer::query()
            ->with('package')
            ->where(function ($q) use ($router): void {
                $q->where('router_id', $router->id)->orWhereNull('router_id');
            })
            ->whereNotNull('pppoe_username')
            ->where('pppoe_username', '!=', '')
            ->get();

        $onlyInWeb = [];
        $profileMismatches = [];
        $statusMismatches = [];
        $seenSecrets = [];
        $matched = 0;

        foreach ($customers as $customer) {
            $username = trim((string) $customer->pppoe_username);
            if (! isset($secretsByName[$username])) {
                $onlyInWeb[] = [
                    'customer_id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'pppoe_username' => $username,
                    'expected_profile' => $customer->status === CustomerStatus::Isolated
                        ? $isolationProfile
                        : ($customer->package?->pppoe_profile ?? 'default'),
                    'status' => $customer->status->label(),
                ];

                continue;
            }

            $seenSecrets[$username] = true;
            $secret = $secretsByName[$username];
            $expectedProfile = $customer->status === CustomerStatus::Isolated
                ? $isolationProfile
                : ($customer->package?->pppoe_profile ?? 'default');
            $actualProfile = (string) ($secret['profile'] ?? '');
            $expectedDisabled = $customer->status === CustomerStatus::Stopped;
            $actualDisabled = (bool) ($secret['disabled'] ?? false);
            $isManaged = str_starts_with((string) ($secret['comment'] ?? ''), $prefix);

            $hasMismatch = false;
            if ($expectedProfile !== '' && $actualProfile !== $expectedProfile && $customer->status !== CustomerStatus::Stopped) {
                $hasMismatch = true;
                $profileMismatches[] = [
                    'customer_id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'pppoe_username' => $username,
                    'expected_profile' => $expectedProfile,
                    'actual_profile' => $actualProfile,
                    'is_managed' => $isManaged,
                ];
            }

            if ($expectedDisabled !== $actualDisabled) {
                $hasMismatch = true;
                $statusMismatches[] = [
                    'customer_id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'pppoe_username' => $username,
                    'expected_state' => $expectedDisabled ? 'Nonaktif (Berhenti)' : 'Aktif',
                    'actual_state' => $actualDisabled ? 'Nonaktif' : 'Aktif',
                    'is_managed' => $isManaged,
                ];
            }

            if (! $hasMismatch) {
                $matched++;
            }
        }

        $onlyInRouter = [];
        foreach ($secretsByName as $username => $secret) {
            if (isset($seenSecrets[$username])) {
                continue;
            }

            $profile = (string) ($secret['profile'] ?? '');
            $matchedPackage = $packagesByProfile->get($profile);

            $onlyInRouter[] = [
                'name' => $username,
                'profile' => $profile,
                'service' => (string) ($secret['service'] ?? 'pppoe'),
                'disabled' => (bool) ($secret['disabled'] ?? false),
                'comment' => (string) ($secret['comment'] ?? ''),
                'suggested_package_id' => $matchedPackage?->id,
                'suggested_package_name' => $matchedPackage?->name,
            ];
        }

        return [
            'success' => true,
            'simulated' => $secretsRes['simulated'],
            'message' => $secretsRes['message'],
            'only_in_router' => $onlyInRouter,
            'only_in_web' => $onlyInWeb,
            'profile_mismatches' => $profileMismatches,
            'status_mismatches' => $statusMismatches,
            'matched_count' => $matched,
        ];
    }

    /**
     * Impor PPPoE secret terpilih dari router menjadi pelanggan di web.
     *
     * @param  list<array{username: string, profile: string, name?: string, phone?: string, address?: string, due_day?: int, package_id?: int|null}>  $selectedSecrets
     * @return array{created: int, skipped: int, errors: list<string>}
     */
    public function importSecrets(Router $router, array $selectedSecrets, int $defaultDueDay = 10): array
    {
        $packagesByProfile = Package::query()->get()->keyBy('pppoe_profile');
        $fallbackPackage = Package::query()->where('is_active', true)->orderBy('id')->first();

        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($selectedSecrets as $item) {
            $username = trim((string) ($item['username'] ?? ''));
            if ($username === '') {
                $skipped++;

                continue;
            }

            if (Customer::query()->where('pppoe_username', $username)->exists()) {
                $skipped++;

                continue;
            }

            $packageId = ! empty($item['package_id'])
                ? (int) $item['package_id']
                : ($packagesByProfile->get((string) ($item['profile'] ?? ''))?->id ?? $fallbackPackage?->id);

            if (! $packageId) {
                $errors[] = "Secret '{$username}': tidak ada paket yang cocok dengan profil '{$item['profile']}'.";

                continue;
            }

            Customer::query()->create([
                'name' => trim((string) ($item['name'] ?? $username)),
                'phone' => trim((string) ($item['phone'] ?? '628000000000')),
                'address' => trim((string) ($item['address'] ?? "Impor dari router {$router->name}")),
                'package_id' => $packageId,
                'router_id' => $router->id,
                'pppoe_username' => $username,
                'due_day' => max(1, min(31, (int) ($item['due_day'] ?? $defaultDueDay))),
                'status' => CustomerStatus::Active,
                'notes' => "Diimpor dari PPPoE secret router {$router->name} — mohon lengkapi nomor WA & alamat.",
            ]);

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Terapkan perubahan pelanggan (baru / ganti paket / berhenti / aktif kembali) ke router.
     *
     * @return array{success: bool, message: string}
     */
    public function syncCustomer(Customer $customer, string $action, ?User $actor = null): array
    {
        $customer->loadMissing(['router', 'package']);
        $router = $customer->router ?? Router::query()->where('is_active', true)->orderBy('id')->first();

        if (! $router || blank($customer->pppoe_username)) {
            return ['success' => false, 'message' => 'Pelanggan belum memiliki router atau username PPPoE.'];
        }

        $username = trim((string) $customer->pppoe_username);
        $prefix = (string) ($router->managed_comment_prefix ?: 'TantriCell');
        $comment = "{$prefix}:{$customer->code}";
        $isolationProfile = (string) ($router->isolation_profile ?: Setting::getValue('mikrotik.isolation_profile', 'isolir'));
        $targetProfile = $customer->status === CustomerStatus::Isolated
            ? $isolationProfile
            : (string) ($customer->package?->pppoe_profile ?? 'default');

        $res = match ($action) {
            'create' => $this->gateway->createPppoeSecret($router, $username, Str::random(12), $targetProfile, $comment),
            'update_profile' => $this->gateway->updatePppoeSecretProfile($router, $username, $targetProfile, $prefix),
            'disable' => $this->gateway->setPppoeSecretDisabled($router, $username, true, $prefix),
            'enable' => $this->gateway->setPppoeSecretDisabled($router, $username, false, $prefix),
            default => ['success' => false, 'simulated' => true, 'message' => "Aksi sinkronisasi tidak dikenal: {$action}"],
        };

        RouterLog::query()->create([
            'router_id' => $router->id,
            'customer_id' => $customer->id,
            'pppoe_username' => $username,
            'action' => "sync_{$action}",
            'simulated' => $res['simulated'],
            'result' => $res['success'] ? 'success' : 'failed',
            'message' => $res['message'],
            'executed_by' => $actor?->id,
            'created_at' => now(),
        ]);

        return ['success' => $res['success'], 'message' => $res['message']];
    }
}
