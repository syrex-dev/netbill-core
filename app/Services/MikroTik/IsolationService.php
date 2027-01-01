<?php

namespace App\Services\MikroTik;

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\MessageType;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MessageTemplate;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsApp\WhatsAppMessageService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class IsolationService
{
    public function __construct(
        private readonly RouterGateway $gateway,
        private readonly WhatsAppMessageService $whatsapp,
    ) {}

    public function testConnection(Router $router, ?User $actor = null): RouterLog
    {
        $result = $this->gateway->testConnection($router);

        $updates = [
            'last_checked_at' => now(),
            'last_status' => $result['success'] ? ($result['simulated'] ? 'simulated' : 'online') : 'offline',
            'last_error' => $result['success'] ? null : $result['message'],
        ];

        if ($result['success']) {
            $sysInfo = $this->gateway->getSystemInfo($router);
            if ($sysInfo['success'] && ! empty($sysInfo['data'])) {
                $d = $sysInfo['data'];
                $updates['last_identity'] = $d['identity'] ?? $router->name;
                $updates['last_routeros_version'] = $d['version'] ?? null;
                $updates['last_board_name'] = $d['board_name'] ?? null;
                $updates['last_architecture'] = $d['architecture'] ?? null;
                $updates['last_uptime'] = $d['uptime'] ?? null;
                $updates['last_cpu_load'] = $d['cpu_load'] ?? null;
                $updates['last_free_memory'] = $d['free_memory'] ?? null;
                $updates['last_total_memory'] = $d['total_memory'] ?? null;
            }
        }

        $router->update($updates);

        return RouterLog::query()->create([
            'router_id' => $router->id,
            'customer_id' => null,
            'pppoe_username' => null,
            'action' => 'test_connection',
            'simulated' => $result['simulated'],
            'result' => $result['success'] ? 'success' : 'failed',
            'message' => $result['message'],
            'executed_by' => $actor?->id,
            'created_at' => now(),
        ]);
    }

    /**
     * Ambil info secret PPPoE (tanpa password) untuk ditampilkan pada dialog konfirmasi isolir manual.
     *
     * @return array{
     *     has_secret: bool,
     *     router_name: string,
     *     pppoe_username: string,
     *     profile: ?string,
     *     comment: string,
     *     is_managed: bool,
     *     read_only: bool,
     *     simulated: bool
     * }
     */
    public function inspectSecretForConfirmation(Customer $customer): array
    {
        $customer->loadMissing('router');
        $router = $customer->router ?? Router::query()->where('is_active', true)->orderBy('id')->first();
        $username = trim((string) ($customer->pppoe_username ?? ''));
        $isSimulated = (bool) Setting::getValue('mikrotik.simulation_mode', true);

        if (! $router || $username === '') {
            return [
                'has_secret' => false,
                'router_name' => $router?->name ?? 'Belum ada router aktif',
                'pppoe_username' => $username,
                'profile' => null,
                'comment' => '',
                'is_managed' => false,
                'read_only' => (bool) ($router?->read_only ?? true),
                'simulated' => $isSimulated,
            ];
        }

        $prefix = (string) ($router->managed_comment_prefix ?: 'TantriCell');
        $secretsRes = $this->gateway->getPppoeSecrets($router);
        $matched = null;
        if ($secretsRes['success']) {
            foreach ($secretsRes['data'] as $row) {
                if (trim((string) ($row['name'] ?? '')) === $username) {
                    $matched = $row;
                    break;
                }
            }
        }

        $comment = (string) ($matched['comment'] ?? '');

        return [
            'has_secret' => true,
            'router_name' => $router->name,
            'pppoe_username' => $username,
            'profile' => $matched !== null ? (string) ($matched['profile'] ?? '') : null,
            'comment' => $comment,
            'is_managed' => $matched !== null && $prefix !== '' && str_starts_with($comment, $prefix),
            'read_only' => (bool) $router->read_only,
            'simulated' => (bool) ($secretsRes['simulated'] ?? $isSimulated),
        ];
    }

    /**
     * @return array{success: bool, simulated: bool, message: string, log: ?RouterLog}
     */
    public function isolateCustomer(
        Customer $customer,
        ?User $actor = null,
        ?Invoice $triggerInvoice = null,
        bool $notifyWhatsApp = true,
    ): array {
        if ($customer->status === CustomerStatus::Stopped) {
            return ['success' => false, 'simulated' => false, 'message' => 'Pelanggan berstatus Berhenti.', 'log' => null];
        }

        if ($customer->isolation_exempt) {
            return ['success' => false, 'simulated' => false, 'message' => 'Pelanggan dikecualikan dari isolir.', 'log' => null];
        }

        $isSimulationMode = (bool) Setting::getValue('mikrotik.simulation_mode', (bool) env('MIKROTIK_SIMULATION_MODE', true));
        $customer->loadMissing(['router', 'package']);
        $router = $customer->router ?? Router::query()->where('is_active', true)->orderBy('id')->first();
        $pppoeUsername = trim((string) ($customer->pppoe_username ?? ''));
        $isolationProfile = (string) ($router?->isolation_profile ?: Setting::getValue('mikrotik.isolation_profile', 'isolir'));
        $capturedOriginalProfile = filled($customer->original_pppoe_profile)
            ? (string) $customer->original_pppoe_profile
            : null;

        if ($router && $pppoeUsername !== '') {
            // Baca profil asli secret terlebih dahulu (tanpa password) agar saat buka isolir kembali ke profil semula
            $secretsRes = $this->gateway->getPppoeSecrets($router);
            $matchedSecret = null;

            if ($secretsRes['success']) {
                foreach ($secretsRes['data'] as $row) {
                    if (trim((string) ($row['name'] ?? '')) === $pppoeUsername) {
                        $matchedSecret = $row;
                        break;
                    }
                }

                if ($matchedSecret !== null) {
                    $currentProfile = trim((string) ($matchedSecret['profile'] ?? ''));
                    if ($currentProfile !== '' && $currentProfile !== $isolationProfile) {
                        $capturedOriginalProfile = $currentProfile;
                    }
                } elseif (! $secretsRes['simulated'] && ! $isSimulationMode) {
                    $failMessage = "PPPoE secret '{$pppoeUsername}' tidak ditemukan di router {$router->name}. Status pelanggan tidak diubah.";
                    $log = RouterLog::query()->create([
                        'router_id' => $router->id,
                        'customer_id' => $customer->id,
                        'pppoe_username' => $pppoeUsername,
                        'action' => 'isolate',
                        'simulated' => false,
                        'result' => 'failed',
                        'message' => $failMessage,
                        'executed_by' => $actor?->id,
                        'created_at' => now(),
                    ]);

                    return ['success' => false, 'simulated' => false, 'message' => $failMessage, 'log' => $log];
                }
            } elseif (! $secretsRes['simulated'] && ! $isSimulationMode) {
                $failMessage = "Gagal membaca profil asli secret '{$pppoeUsername}' sebelum isolir: {$secretsRes['message']} Status pelanggan tidak diubah.";
                $log = RouterLog::query()->create([
                    'router_id' => $router->id,
                    'customer_id' => $customer->id,
                    'pppoe_username' => $pppoeUsername,
                    'action' => 'isolate',
                    'simulated' => false,
                    'result' => 'failed',
                    'message' => $failMessage,
                    'executed_by' => $actor?->id,
                    'created_at' => now(),
                ]);

                return ['success' => false, 'simulated' => false, 'message' => $failMessage, 'log' => $log];
            }

            $res = $this->gateway->isolate($router, $pppoeUsername, $isolationProfile);
            $success = $res['success'];
            $simulated = (bool) ($res['simulated'] || $isSimulationMode);
            $message = $res['message'];
            if ($success && $simulated && ! str_contains(strtolower($message), 'status')) {
                $message .= ' Status pelanggan tidak diubah dan pesan WA tidak dikirim.';
            }
        } elseif ($isSimulationMode) {
            $success = true;
            $simulated = true;
            $message = $router
                ? "Mode simulasi: username PPPoE kosong untuk {$customer->name}. Status pelanggan tidak diubah dan pesan WA tidak dikirim."
                : "Mode simulasi: belum ada router aktif untuk {$customer->name}. Status pelanggan tidak diubah dan pesan WA tidak dikirim.";
        } else {
            $success = false;
            $simulated = false;
            $message = $router
                ? "Gagal isolir: username PPPoE pelanggan {$customer->name} kosong. Status pelanggan tidak diubah."
                : "Gagal isolir: belum ada router aktif untuk pelanggan {$customer->name}. Status pelanggan tidak diubah.";
        }

        $log = RouterLog::query()->create([
            'router_id' => $router?->id,
            'customer_id' => $customer->id,
            'pppoe_username' => $pppoeUsername !== '' ? $pppoeUsername : null,
            'action' => 'isolate',
            'simulated' => $simulated,
            'result' => $success ? 'success' : 'failed',
            'message' => $message,
            'executed_by' => $actor?->id,
            'created_at' => now(),
        ]);

        // Hanya ubah status pelanggan dan kirim WA isolir pada eksekusi nyata (bukan simulasi)
        if ($success && ! $simulated) {
            $update = ['status' => CustomerStatus::Isolated];
            if ($capturedOriginalProfile !== null && $capturedOriginalProfile !== '') {
                $update['original_pppoe_profile'] = $capturedOriginalProfile;
            }
            $customer->update($update);

            if ($notifyWhatsApp) {
                $template = MessageTemplate::query()
                    ->where('type', MessageType::Isolated->value)
                    ->where('is_active', true)
                    ->first();
                if ($template) {
                    $invoice = $triggerInvoice ?? $customer->invoices()->overdue()->orderBy('due_date')->first();
                    $rendered = $this->whatsapp->renderTemplate($template->body, $customer, $invoice);
                    $this->whatsapp->enqueue(
                        customer: $customer,
                        type: MessageType::Isolated,
                        body: $rendered,
                        invoice: $invoice,
                        template: $template,
                        idempotencyKey: $invoice ? "invoice:{$invoice->id}:type:isolated" : null,
                        createdBy: $actor?->id,
                    );
                }
            }
        }

        return ['success' => $success, 'simulated' => $simulated, 'message' => $message, 'log' => $log];
    }

    /**
     * @return array{success: bool, simulated: bool, message: string, log: ?RouterLog}
     */
    public function unisolateCustomer(Customer $customer, ?User $actor = null): array
    {
        if ($customer->status === CustomerStatus::Stopped) {
            return ['success' => false, 'simulated' => false, 'message' => 'Pelanggan berstatus Berhenti.', 'log' => null];
        }

        $isSimulationMode = (bool) Setting::getValue('mikrotik.simulation_mode', (bool) env('MIKROTIK_SIMULATION_MODE', true));
        $customer->loadMissing(['router', 'package']);
        $router = $customer->router ?? Router::query()->where('is_active', true)->orderBy('id')->first();
        $pppoeUsername = trim((string) ($customer->pppoe_username ?? ''));
        $restoreProfile = filled($customer->original_pppoe_profile)
            ? (string) $customer->original_pppoe_profile
            : (string) ($customer->package?->pppoe_profile ?? 'default');

        if ($router && $pppoeUsername !== '') {
            $res = $this->gateway->unisolate($router, $pppoeUsername, $restoreProfile);
            $success = $res['success'];
            $simulated = (bool) ($res['simulated'] || $isSimulationMode);
            $message = $res['message'];
            if ($success && $simulated && ! str_contains(strtolower($message), 'status')) {
                $message .= ' Status pelanggan tidak diubah.';
            }
        } elseif ($isSimulationMode) {
            $success = true;
            $simulated = true;
            $message = $router
                ? "Mode simulasi: username PPPoE kosong untuk {$customer->name}. Status pelanggan tidak diubah."
                : "Mode simulasi: belum ada router aktif untuk {$customer->name}. Status pelanggan tidak diubah.";
        } else {
            $success = false;
            $simulated = false;
            $message = $router
                ? "Gagal buka isolir: username PPPoE pelanggan {$customer->name} kosong. Status pelanggan tidak diubah."
                : "Gagal buka isolir: belum ada router aktif untuk pelanggan {$customer->name}. Status pelanggan tidak diubah.";
        }

        $log = RouterLog::query()->create([
            'router_id' => $router?->id,
            'customer_id' => $customer->id,
            'pppoe_username' => $pppoeUsername !== '' ? $pppoeUsername : null,
            'action' => 'unisolate',
            'simulated' => $simulated,
            'result' => $success ? 'success' : 'failed',
            'message' => $message,
            'executed_by' => $actor?->id,
            'created_at' => now(),
        ]);

        if ($success && ! $simulated) {
            $customer->update([
                'status' => CustomerStatus::Active,
                'original_pppoe_profile' => null,
            ]);
        }

        return ['success' => $success, 'simulated' => $simulated, 'message' => $message, 'log' => $log];
    }

    /**
     * Aturan bisnis #5: isolir otomatis pelanggan aktif yang menunggak > N hari (default 7).
     *
     * @return array{isolated: int, simulated: int, skipped: int}
     */
    public function autoIsolateOverdue(?CarbonInterface $asOf = null): array
    {
        $today = $asOf ? CarbonImmutable::instance($asOf)->startOfDay() : CarbonImmutable::today();
        $graceDays = max(0, (int) Setting::getValue('billing.isolation_grace_days', 7));
        $cutoffDate = $today->subDays($graceDays)->toDateString();

        $isolated = 0;
        $simulated = 0;
        $skipped = 0;

        $overdueInvoices = Invoice::query()
            ->with(['customer.router', 'customer.package'])
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->whereDate('due_date', '<', $cutoffDate)
            ->orderBy('due_date')
            ->get();

        $seenCustomerIds = [];
        foreach ($overdueInvoices as $invoice) {
            $customer = $invoice->customer;
            if (! $customer || isset($seenCustomerIds[$customer->id])) {
                continue;
            }
            $seenCustomerIds[$customer->id] = true;

            if ($customer->status !== CustomerStatus::Active || $customer->isolation_exempt || ! $customer->auto_isolation_enabled) {
                $skipped++;

                continue;
            }

            $res = $this->isolateCustomer($customer, null, $invoice, true);
            if ($res['success'] && ! empty($res['simulated'])) {
                $simulated++;
            } elseif ($res['success']) {
                $isolated++;
            } else {
                $skipped++;
            }
        }

        return ['isolated' => $isolated, 'simulated' => $simulated, 'skipped' => $skipped];
    }

    /**
     * Aturan bisnis #6: buka isolir otomatis setelah semua tagihan menunggak lunas.
     */
    public function unisolateIfSettled(Customer $customer, ?User $actor = null): bool
    {
        $customer->refresh();
        if ($customer->status !== CustomerStatus::Isolated) {
            return false;
        }

        $stillHasOverdue = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->whereDate('due_date', '<', today()->toDateString())
            ->exists();

        if ($stillHasOverdue) {
            return false;
        }

        $res = $this->unisolateCustomer($customer, $actor);

        return $res['success'];
    }
}
