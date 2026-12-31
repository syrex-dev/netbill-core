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
     * @return array{success: bool, message: string, log: ?RouterLog}
     */
    public function isolateCustomer(
        Customer $customer,
        ?User $actor = null,
        ?Invoice $triggerInvoice = null,
        bool $notifyWhatsApp = true,
    ): array {
        if ($customer->status === CustomerStatus::Stopped) {
            return ['success' => false, 'message' => 'Pelanggan berstatus Berhenti.', 'log' => null];
        }

        if ($customer->isolation_exempt) {
            return ['success' => false, 'message' => 'Pelanggan dikecualikan dari isolir.', 'log' => null];
        }

        $customer->loadMissing(['router', 'package']);
        $router = $customer->router ?? Router::query()->where('is_active', true)->orderBy('id')->first();
        $isSimulated = (bool) Setting::getValue('mikrotik.simulation_mode', true);
        $pppoeUsername = (string) ($customer->pppoe_username ?? '');
        $isolationProfile = (string) ($router?->isolation_profile ?: Setting::getValue('mikrotik.isolation_profile', 'isolir'));

        if ($router && $pppoeUsername !== '') {
            $res = $this->gateway->isolate($router, $pppoeUsername, $isolationProfile);
            $success = $res['success'];
            $simulated = $res['simulated'];
            $message = $res['message'];
        } else {
            // Tanpa router atau username PPPoE: tetap ubah status secara simulasi dan catat log
            $success = true;
            $simulated = true;
            $message = $router
                ? 'Username PPPoE kosong; status diubah menjadi Isolir tanpa perintah router.'
                : 'Belum ada router aktif; status diubah menjadi Isolir (simulasi).';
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

        if ($success) {
            $customer->update(['status' => CustomerStatus::Isolated]);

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

        return ['success' => $success, 'message' => $message, 'log' => $log];
    }

    /**
     * @return array{success: bool, message: string, log: ?RouterLog}
     */
    public function unisolateCustomer(Customer $customer, ?User $actor = null): array
    {
        if ($customer->status === CustomerStatus::Stopped) {
            return ['success' => false, 'message' => 'Pelanggan berstatus Berhenti.', 'log' => null];
        }

        $customer->loadMissing(['router', 'package']);
        $router = $customer->router ?? Router::query()->where('is_active', true)->orderBy('id')->first();
        $pppoeUsername = (string) ($customer->pppoe_username ?? '');
        $packageProfile = (string) ($customer->package?->pppoe_profile ?? 'default');

        if ($router && $pppoeUsername !== '') {
            $res = $this->gateway->unisolate($router, $pppoeUsername, $packageProfile);
            $success = $res['success'];
            $simulated = $res['simulated'];
            $message = $res['message'];
        } else {
            $success = true;
            $simulated = true;
            $message = $router
                ? 'Username PPPoE kosong; status diubah menjadi Aktif tanpa perintah router.'
                : 'Belum ada router aktif; status diubah menjadi Aktif (simulasi).';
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

        if ($success) {
            $customer->update(['status' => CustomerStatus::Active]);
        }

        return ['success' => $success, 'message' => $message, 'log' => $log];
    }

    /**
     * Aturan bisnis #5: isolir otomatis pelanggan aktif yang menunggak > N hari (default 7).
     *
     * @return array{isolated: int, skipped: int}
     */
    public function autoIsolateOverdue(?CarbonInterface $asOf = null): array
    {
        $today = $asOf ? CarbonImmutable::instance($asOf)->startOfDay() : CarbonImmutable::today();
        $graceDays = max(0, (int) Setting::getValue('billing.isolation_grace_days', 7));
        $cutoffDate = $today->subDays($graceDays)->toDateString();

        $isolated = 0;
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

            if ($customer->status !== CustomerStatus::Active || $customer->isolation_exempt) {
                $skipped++;

                continue;
            }

            $res = $this->isolateCustomer($customer, null, $invoice, true);
            if ($res['success']) {
                $isolated++;
            } else {
                $skipped++;
            }
        }

        return ['isolated' => $isolated, 'skipped' => $skipped];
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
