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

            $existsOnRouter = Customer::query()
                ->whereRaw('COALESCE(router_id, 0) = ?', [$router->id])
                ->where('pppoe_username', $username)
                ->exists();

            if ($existsOnRouter) {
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
                'notes' => "Diimpor dari PPPoE secret router {$router->name} - mohon lengkapi nomor WA & alamat.",
            ]);

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Terapkan perubahan pelanggan (baru / ganti paket / berhenti / aktif kembali) ke router.
     *
     * @return array{success: bool, message: string, generated_password?: ?string}
     */
    public function syncCustomer(Customer $customer, string $action, ?User $actor = null, ?string $password = null): array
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

        $generatedPassword = null;
        if ($action === 'create') {
            $generatedPassword = filled($password)
                ? trim((string) $password)
                : (filled($customer->pppoe_password) ? (string) $customer->pppoe_password : Str::random(12));
        }

        $res = match ($action) {
            'create' => $this->gateway->createPppoeSecret($router, $username, (string) $generatedPassword, $targetProfile, $comment),
            'update_profile' => $this->gateway->updatePppoeSecretProfile($router, $username, $targetProfile, $prefix),
            'disable' => $this->gateway->setPppoeSecretDisabled($router, $username, true, $prefix),
            'enable' => $this->gateway->setPppoeSecretDisabled($router, $username, false, $prefix),
            default => ['success' => false, 'simulated' => true, 'message' => "Aksi sinkronisasi tidak dikenal: {$action}"],
        };

        if ($action === 'create' && $res['success'] && $generatedPassword !== null) {
            $customer->update(['pppoe_password' => $generatedPassword]);
        }

        // Jangan pernah menulis password plaintext ke RouterLog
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

        $output = ['success' => $res['success'], 'message' => $res['message']];
        if ($action === 'create' && $res['success'] && $generatedPassword !== null) {
            $output['generated_password'] = $generatedPassword;
        }

        return $output;
    }

    /**
     * Ambil daftar PPPoE secret beserta status online, terakhir putus, dan pemilik di web (hanya baca, tanpa password).
     *
     * @return array{
     *     success: bool,
     *     simulated: bool,
     *     message: string,
     *     secrets: list<array<string, mixed>>
     * }
     */
    public function getSecretsWithStatus(Router $router): array
    {
        $secretsRes = $this->gateway->getPppoeSecrets($router);
        if (! $secretsRes['success']) {
            return [
                'success' => false,
                'simulated' => (bool) ($secretsRes['simulated'] ?? false),
                'message' => $secretsRes['message'],
                'secrets' => [],
            ];
        }

        $sessionsRes = $this->gateway->getActiveSessions($router);
        $activeByName = [];
        if ($sessionsRes['success']) {
            foreach ($sessionsRes['data'] as $session) {
                $sName = trim((string) ($session['name'] ?? ''));
                if ($sName !== '') {
                    $activeByName[$sName] = $session;
                }
            }
        }

        $prefix = (string) ($router->managed_comment_prefix ?: 'TantriCell');
        $linkedByUsername = Customer::query()
            ->where('router_id', $router->id)
            ->whereNotNull('pppoe_username')
            ->where('pppoe_username', '!=', '')
            ->get(['id', 'code', 'name', 'pppoe_username', 'status'])
            ->keyBy(fn (Customer $c): string => trim((string) $c->pppoe_username));

        $packagesByProfile = Package::query()->get()->keyBy('pppoe_profile');

        $secrets = [];
        foreach ($secretsRes['data'] as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $active = $activeByName[$name] ?? null;
            $comment = (string) ($row['comment'] ?? '');
            $profile = (string) ($row['profile'] ?? '');
            $linked = $linkedByUsername->get($name);
            $pkg = $packagesByProfile->get($profile);

            $secrets[] = [
                'name' => $name,
                'profile' => $profile,
                'service' => (string) ($row['service'] ?? 'pppoe'),
                'disabled' => (bool) ($row['disabled'] ?? false),
                'comment' => $comment,
                'last_logged_out' => (string) ($row['last_logged_out'] ?? ''),
                'is_managed' => $prefix !== '' && str_starts_with($comment, $prefix),
                'is_online' => $active !== null,
                'active_address' => (string) ($active['address'] ?? ''),
                'active_uptime' => (string) ($active['uptime'] ?? ''),
                'active_caller_id' => (string) ($active['caller_id'] ?? ''),
                'linked_customer_id' => $linked?->id,
                'linked_customer_code' => $linked?->code,
                'linked_customer_name' => $linked?->name,
                'suggested_package_id' => $pkg?->id,
                'suggested_package_name' => $pkg?->name,
            ];
        }

        usort($secrets, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return [
            'success' => true,
            'simulated' => (bool) ($secretsRes['simulated'] ?? false),
            'message' => $secretsRes['message'],
            'secrets' => $secrets,
        ];
    }

    /**
     * Data untuk halaman "Cocokkan Secret": daftar secret belum terhubung vs pelanggan tanpa secret,
     * disertai saran kecocokan berbasis nama, kode, dan komentar (TIDAK pernah menghubungkan otomatis).
     *
     * @return array{
     *     success: bool,
     *     simulated: bool,
     *     message: string,
     *     unlinked_secrets: list<array<string, mixed>>,
     *     unlinked_customers: list<array<string, mixed>>,
     *     linked_count: int
     * }
     */
    public function matchingOverview(Router $router): array
    {
        $res = $this->getSecretsWithStatus($router);
        if (! $res['success']) {
            return [
                'success' => false,
                'simulated' => $res['simulated'],
                'message' => $res['message'],
                'unlinked_secrets' => [],
                'unlinked_customers' => [],
                'linked_count' => 0,
            ];
        }

        $linkedCount = 0;
        $unlinkedSecrets = [];
        foreach ($res['secrets'] as $secret) {
            if ($secret['linked_customer_id'] !== null) {
                $linkedCount++;

                continue;
            }
            $unlinkedSecrets[] = $secret;
        }

        $unlinkedCustomerModels = Customer::query()
            ->with(['area', 'package'])
            ->where(function ($q) use ($router): void {
                $q->where('router_id', $router->id)->orWhereNull('router_id');
            })
            ->where(function ($q): void {
                $q->whereNull('pppoe_username')->orWhere('pppoe_username', '');
            })
            ->orderBy('name')
            ->get();

        // Hitung saran kecocokan untuk setiap secret belum terhubung
        foreach ($unlinkedSecrets as &$secret) {
            $suggestions = [];
            foreach ($unlinkedCustomerModels as $customer) {
                $match = $this->scoreSecretCustomerMatch($secret, $customer);
                if ($match['score'] >= 45) {
                    $suggestions[] = [
                        'customer_id' => $customer->id,
                        'code' => $customer->code,
                        'name' => $customer->name,
                        'area' => $customer->area?->name ?? '-',
                        'package' => $customer->package?->name ?? '-',
                        'score' => $match['score'],
                        'reason' => $match['reason'],
                    ];
                }
            }
            usort($suggestions, fn (array $a, array $b): int => $b['score'] <=> $a['score']);
            $secret['suggestions'] = array_slice($suggestions, 0, 3);
        }
        unset($secret);

        // Hitung saran kecocokan untuk setiap pelanggan tanpa secret
        $unlinkedCustomers = [];
        foreach ($unlinkedCustomerModels as $customer) {
            $suggestions = [];
            foreach ($unlinkedSecrets as $secret) {
                $match = $this->scoreSecretCustomerMatch($secret, $customer);
                if ($match['score'] >= 45) {
                    $suggestions[] = [
                        'name' => $secret['name'],
                        'profile' => $secret['profile'],
                        'comment' => $secret['comment'],
                        'is_online' => $secret['is_online'],
                        'last_logged_out' => $secret['last_logged_out'],
                        'score' => $match['score'],
                        'reason' => $match['reason'],
                    ];
                }
            }
            usort($suggestions, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

            $unlinkedCustomers[] = [
                'customer_id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'area' => $customer->area?->name ?? '-',
                'package' => $customer->package?->name ?? '-',
                'status' => $customer->status->label(),
                'suggestions' => array_slice($suggestions, 0, 3),
            ];
        }

        return [
            'success' => true,
            'simulated' => $res['simulated'],
            'message' => $res['message'],
            'unlinked_secrets' => $unlinkedSecrets,
            'unlinked_customers' => $unlinkedCustomers,
            'linked_count' => $linkedCount,
        ];
    }

    /**
     * Hubungkan PPPoE secret ke pelanggan - HANYA menyimpan di database web, TIDAK mengubah router.
     *
     * @param  array<string, mixed>|null  $liveStatus
     * @return array{success: bool, message: string}
     */
    public function linkSecret(Customer $customer, Router $router, string $username, ?array $liveStatus = null): array
    {
        $cleanUsername = trim($username);
        if ($cleanUsername === '') {
            return ['success' => false, 'message' => 'Nama secret PPPoE tidak boleh kosong.'];
        }

        $conflict = Customer::query()
            ->where('id', '!=', $customer->id)
            ->whereRaw('COALESCE(router_id, 0) = ?', [$router->id])
            ->where('pppoe_username', $cleanUsername)
            ->first(['id', 'code', 'name']);

        if ($conflict) {
            return [
                'success' => false,
                'message' => "Secret '{$cleanUsername}' di router {$router->name} sudah terhubung ke {$conflict->name} ({$conflict->code}). Satu secret hanya untuk satu pelanggan per router.",
            ];
        }

        $secretChanged = $customer->pppoe_username !== $cleanUsername || (int) $customer->router_id !== (int) $router->id;
        $data = [
            'router_id' => $router->id,
            'pppoe_username' => $cleanUsername,
        ];

        if ($secretChanged) {
            $data['original_pppoe_profile'] = null;
        }

        if ($liveStatus !== null) {
            $isOnline = (bool) ($liveStatus['is_online'] ?? false);
            $data['is_online'] = $isOnline;
            if ($isOnline) {
                $data['last_seen_at'] = now();
                if (! empty($liveStatus['active_address'])) {
                    $data['last_ip_address'] = (string) $liveStatus['active_address'];
                }
                if (! empty($liveStatus['active_caller_id'])) {
                    $data['last_caller_id'] = (string) $liveStatus['active_caller_id'];
                }
            }
        }

        $customer->update($data);

        return [
            'success' => true,
            'message' => "Secret '{$cleanUsername}' berhasil dihubungkan ke {$customer->name} (hanya data web, router tidak diubah).",
        ];
    }

    /**
     * Lepas hubungan PPPoE secret dari pelanggan - HANYA mengubah database web, TIDAK mengubah router.
     *
     * @return array{success: bool, message: string}
     */
    public function unlinkSecret(Customer $customer): array
    {
        $oldUsername = trim((string) ($customer->pppoe_username ?? ''));
        if ($oldUsername === '') {
            return ['success' => false, 'message' => 'Pelanggan belum memiliki secret PPPoE yang terhubung.'];
        }

        $customer->update([
            'pppoe_username' => null,
            'original_pppoe_profile' => null,
            'is_online' => false,
        ]);

        return [
            'success' => true,
            'message' => "Secret '{$oldUsername}' dilepas dari {$customer->name} (router tidak diubah).",
        ];
    }

    /**
     * Perbarui status online/offline & trafik live satu pelanggan dari router secara baca-saja.
     *
     * @return array{success: bool, message: string, data: array<string, mixed>}
     */
    public function refreshCustomerLiveStatus(Customer $customer): array
    {
        $customer->loadMissing('router');
        $router = $customer->router;
        $username = trim((string) ($customer->pppoe_username ?? ''));

        if (! $router || $username === '') {
            return ['success' => false, 'message' => 'Pelanggan belum terhubung ke router dan secret PPPoE.', 'data' => []];
        }

        $secretsRes = $this->getSecretsWithStatus($router);
        if (! $secretsRes['success']) {
            return ['success' => false, 'message' => $secretsRes['message'], 'data' => []];
        }

        $matched = collect($secretsRes['secrets'])->first(fn (array $s): bool => $s['name'] === $username);
        if (! $matched) {
            return ['success' => false, 'message' => "Secret '{$username}' tidak ditemukan di router {$router->name}.", 'data' => []];
        }

        $isOnline = (bool) $matched['is_online'];
        $updates = ['is_online' => $isOnline];
        if ($isOnline) {
            $updates['last_seen_at'] = now();
            if ($matched['active_address'] !== '') {
                $updates['last_ip_address'] = $matched['active_address'];
            }
            if ($matched['active_caller_id'] !== '') {
                $updates['last_caller_id'] = $matched['active_caller_id'];
            }
        }
        $customer->forceFill($updates)->saveQuietly();

        return [
            'success' => true,
            'message' => $isOnline
                ? "Online (IP: {$matched['active_address']}, Uptime: {$matched['active_uptime']})."
                : 'Offline'.($matched['last_logged_out'] !== '' ? " (terakhir putus: {$matched['last_logged_out']})." : '.'),
            'data' => $matched,
        ];
    }

    /**
     * Hitung skor & alasan saran kecocokan antara PPPoE secret dan pelanggan (tanpa auto-link).
     *
     * @param  array<string, mixed>  $secret
     * @return array{score: int, reason: string}
     */
    private function scoreSecretCustomerMatch(array $secret, Customer $customer): array
    {
        $secretName = mb_strtolower(trim((string) ($secret['name'] ?? '')));
        $secretComment = mb_strtolower(trim((string) ($secret['comment'] ?? '')));
        $custCode = mb_strtolower(trim((string) $customer->code));
        $custName = mb_strtolower(trim((string) $customer->name));

        $normSecret = $this->normalizeForMatch($secretName);
        $normComment = $this->normalizeForMatch($secretComment);
        $normName = $this->normalizeForMatch($custName);
        $nameTokens = array_values(array_filter(explode(' ', $normName), fn (string $t): bool => mb_strlen($t) >= 3));

        $bestScore = 0;
        $reasons = [];

        // 1. Kode pelanggan ada di komentar atau nama secret
        if ($custCode !== '' && (str_contains($secretComment, $custCode) || str_contains($secretName, $custCode))) {
            $bestScore = max($bestScore, 98);
            $reasons[] = "Kode {$customer->code} ada di secret";
        }

        // 2. Nama lengkap cocok persis / substring
        if ($normName !== '' && $normSecret !== '') {
            if ($normSecret === $normName) {
                $bestScore = max($bestScore, 95);
                $reasons[] = 'Nama secret sama dengan nama pelanggan';
            } elseif (str_contains($normSecret, $normName) || str_contains($normName, $normSecret)) {
                $bestScore = max($bestScore, 80);
                $reasons[] = 'Nama secret mirip nama pelanggan';
            }
        }

        // 3. Komentar berisi nama pelanggan
        if ($normName !== '' && $normComment !== '' && str_contains($normComment, $normName)) {
            $bestScore = max($bestScore, 90);
            $reasons[] = 'Komentar secret memuat nama pelanggan';
        }

        // 4. Token nama pelanggan (mis. "slamet" cocok "slamet_ga")
        $matchedTokens = 0;
        foreach ($nameTokens as $token) {
            if (str_contains($normSecret, $token) || str_contains($normComment, $token)) {
                $matchedTokens++;
            }
        }
        if ($matchedTokens > 0 && count($nameTokens) > 0) {
            $ratio = $matchedTokens / count($nameTokens);
            $tokenScore = (int) round(45 + ($ratio * 40));
            if ($tokenScore > $bestScore) {
                $bestScore = $tokenScore;
            }
            $reasons[] = "Cocok {$matchedTokens}/".count($nameTokens).' kata nama';
        }

        // 5. Fallback similar_text
        if ($bestScore < 45 && $normName !== '' && $normSecret !== '') {
            $percent = 0.0;
            similar_text($normSecret, $normName, $percent);
            if ($percent >= 60.0) {
                $bestScore = (int) round($percent);
                $reasons[] = 'Kemiripan teks '.(int) round($percent).'%';
            }
        }

        return [
            'score' => min(100, $bestScore),
            'reason' => empty($reasons) ? '' : implode(' · ', array_unique($reasons)),
        ];
    }

    private function normalizeForMatch(string $text): string
    {
        $clean = preg_replace('/[^a-z0-9]+/u', ' ', mb_strtolower($text)) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? '');
    }
}
