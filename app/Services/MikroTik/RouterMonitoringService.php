<?php

namespace App\Services\MikroTik;

use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Models\Customer;
use App\Models\CustomerSessionEvent;
use App\Models\CustomerTrafficSample;
use App\Models\Router;
use App\Models\RouterAlert;
use App\Models\RouterBackup;
use App\Models\RouterTrafficSample;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notifications\TelegramNotifier;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RouterMonitoringService
{
    public function __construct(
        private readonly RouterGateway $gateway,
        private readonly WhatsAppGateway $whatsapp,
        private readonly TelegramNotifier $telegram,
    ) {}

    /**
     * Ambil snapshot sistem, trafik interface, sesi aktif, dan status online/offline pelanggan.
     *
     * @return array{
     *     success: bool,
     *     simulated: bool,
     *     message: string,
     *     online_count: int,
     *     connected_events: int,
     *     disconnected_events: int,
     *     traffic_samples: int
     * }
     */
    public function pollRouter(Router $router): array
    {
        $now = now();
        $previousStatus = $router->last_status;
        $sys = $this->gateway->getSystemInfo($router);

        if (! $sys['success']) {
            $router->update([
                'last_checked_at' => $now,
                'last_status' => 'offline',
                'last_error' => $sys['message'],
            ]);

            $this->sendAlertWithCooldown(
                router: $router,
                type: 'router_offline',
                severity: 'critical',
                message: "⚠️ Router *{$router->name}* ({$router->host}) OFFLINE / tidak merespons.\nDetail: {$sys['message']}",
                affectedCount: 1,
            );

            return [
                'success' => false,
                'simulated' => $sys['simulated'],
                'message' => $sys['message'],
                'online_count' => 0,
                'connected_events' => 0,
                'disconnected_events' => 0,
                'traffic_samples' => 0,
            ];
        }

        $info = $sys['data'] ?? [];
        $router->update([
            'last_checked_at' => $now,
            'last_status' => $sys['simulated'] ? 'simulated' : 'online',
            'last_identity' => $info['identity'] ?? $router->name,
            'last_routeros_version' => $info['version'] ?? null,
            'last_board_name' => $info['board_name'] ?? null,
            'last_architecture' => $info['architecture'] ?? null,
            'last_uptime' => $info['uptime'] ?? null,
            'last_cpu_load' => $info['cpu_load'] ?? null,
            'last_free_memory' => $info['free_memory'] ?? null,
            'last_total_memory' => $info['total_memory'] ?? null,
            'last_error' => null,
        ]);

        if ($previousStatus === 'offline') {
            $this->sendAlertWithCooldown(
                router: $router,
                type: 'router_recovered',
                severity: 'info',
                message: "✅ Router *{$router->name}* ({$router->host}) kembali ONLINE.",
                affectedCount: 0,
            );
        }

        $ifaceRes = $this->gateway->getInterfaces($router);
        $interfaces = $ifaceRes['success'] ? ($ifaceRes['data'] ?? []) : [];
        $trafficCount = 0;
        $pppoeInterfaceBytes = [];

        foreach ($interfaces as $iface) {
            $name = (string) ($iface['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $rxBytes = max(0, (int) ($iface['rx_byte'] ?? 0));
            $txBytes = max(0, (int) ($iface['tx_byte'] ?? 0));

            if (preg_match('/^<pppoe-(.+)>$/', $name, $m)) {
                $pppoeInterfaceBytes[$m[1]] = ['rx' => $rxBytes, 'tx' => $txBytes];

                continue;
            }

            $prevSample = RouterTrafficSample::query()
                ->where('router_id', $router->id)
                ->where('interface_name', $name)
                ->orderByDesc('sampled_at')
                ->orderByDesc('id')
                ->first();

            $rxDelta = 0;
            $txDelta = 0;
            $rxBps = 0;
            $txBps = 0;

            if ($prevSample) {
                $rxDelta = $rxBytes >= $prevSample->rx_bytes ? ($rxBytes - $prevSample->rx_bytes) : $rxBytes;
                $txDelta = $txBytes >= $prevSample->tx_bytes ? ($txBytes - $prevSample->tx_bytes) : $txBytes;
                $elapsed = max(1, (int) $prevSample->sampled_at->diffInSeconds($now));
                $rxBps = (int) round(($rxDelta * 8) / $elapsed);
                $txBps = (int) round(($txDelta * 8) / $elapsed);
            }

            RouterTrafficSample::query()->create([
                'router_id' => $router->id,
                'interface_name' => $name,
                'rx_bytes' => $rxBytes,
                'tx_bytes' => $txBytes,
                'rx_delta_bytes' => $rxDelta,
                'tx_delta_bytes' => $txDelta,
                'rx_bps' => $rxBps,
                'tx_bps' => $txBps,
                'sampled_at' => $now,
            ]);
            $trafficCount++;
        }

        $sessionsRes = $this->gateway->getActiveSessions($router);
        $activeByUsername = [];
        foreach (($sessionsRes['success'] ? ($sessionsRes['data'] ?? []) : []) as $sess) {
            $uname = trim((string) ($sess['name'] ?? ''));
            if ($uname !== '') {
                $activeByUsername[$uname] = $sess;
            }
        }

        $customers = Customer::query()
            ->where(function ($q) use ($router): void {
                $q->where('router_id', $router->id)->orWhereNull('router_id');
            })
            ->whereNotNull('pppoe_username')
            ->where('pppoe_username', '!=', '')
            ->get();

        $onlineCount = 0;
        $connectedEvents = 0;
        $disconnectedEvents = 0;
        $disconnectedNames = [];

        foreach ($customers as $customer) {
            $username = trim((string) $customer->pppoe_username);
            $session = $activeByUsername[$username] ?? null;
            $isNowOnline = $session !== null;
            $wasOnline = (bool) $customer->is_online;
            $ifaceUsage = $pppoeInterfaceBytes[$username] ?? null;

            if ($isNowOnline) {
                $onlineCount++;

                if (! $wasOnline) {
                    CustomerSessionEvent::query()->create([
                        'customer_id' => $customer->id,
                        'router_id' => $router->id,
                        'pppoe_username' => $username,
                        'event' => 'connected',
                        'ip_address' => (string) ($session['address'] ?? null),
                        'caller_id' => (string) ($session['caller_id'] ?? null),
                        'uptime' => (string) ($session['uptime'] ?? null),
                        'rx_bytes' => $ifaceUsage['rx'] ?? null,
                        'tx_bytes' => $ifaceUsage['tx'] ?? null,
                        'occurred_at' => $now,
                    ]);
                    $connectedEvents++;
                }

                $customer->forceFill([
                    'is_online' => true,
                    'last_seen_at' => $now,
                    'last_ip_address' => (string) ($session['address'] ?? $customer->last_ip_address),
                    'last_caller_id' => (string) ($session['caller_id'] ?? $customer->last_caller_id),
                ])->saveQuietly();

                if ($ifaceUsage !== null) {
                    $prevCustSample = CustomerTrafficSample::query()
                        ->where('customer_id', $customer->id)
                        ->orderByDesc('sampled_at')
                        ->orderByDesc('id')
                        ->first();

                    $rxDelta = $prevCustSample
                        ? ($ifaceUsage['rx'] >= $prevCustSample->rx_bytes ? $ifaceUsage['rx'] - $prevCustSample->rx_bytes : $ifaceUsage['rx'])
                        : 0;
                    $txDelta = $prevCustSample
                        ? ($ifaceUsage['tx'] >= $prevCustSample->tx_bytes ? $ifaceUsage['tx'] - $prevCustSample->tx_bytes : $ifaceUsage['tx'])
                        : 0;

                    CustomerTrafficSample::query()->create([
                        'customer_id' => $customer->id,
                        'router_id' => $router->id,
                        'rx_bytes' => $ifaceUsage['rx'],
                        'tx_bytes' => $ifaceUsage['tx'],
                        'rx_delta_bytes' => $rxDelta,
                        'tx_delta_bytes' => $txDelta,
                        'sampled_at' => $now,
                    ]);
                }
            } else {
                if ($wasOnline) {
                    CustomerSessionEvent::query()->create([
                        'customer_id' => $customer->id,
                        'router_id' => $router->id,
                        'pppoe_username' => $username,
                        'event' => 'disconnected',
                        'ip_address' => $customer->last_ip_address,
                        'caller_id' => $customer->last_caller_id,
                        'occurred_at' => $now,
                    ]);
                    $disconnectedEvents++;
                    $disconnectedNames[] = $customer->name;
                }

                if ($wasOnline) {
                    $customer->forceFill(['is_online' => false])->saveQuietly();
                }
            }
        }

        $threshold = max(1, (int) Setting::getValue('monitoring.mass_disconnect_threshold', 5));
        if ($disconnectedEvents >= $threshold) {
            $sampleNames = implode(', ', array_slice($disconnectedNames, 0, 5));
            $this->sendAlertWithCooldown(
                router: $router,
                type: 'mass_disconnect',
                severity: 'warning',
                message: "⚠️ Putus massal di router *{$router->name}*: {$disconnectedEvents} pelanggan offline bersamaan.\nContoh: {$sampleNames}",
                affectedCount: $disconnectedEvents,
            );
        }

        return [
            'success' => true,
            'simulated' => $sys['simulated'],
            'message' => "Polling selesai: {$onlineCount} online, {$disconnectedEvents} putus, {$connectedEvents} tersambung.",
            'online_count' => $onlineCount,
            'connected_events' => $connectedEvents,
            'disconnected_events' => $disconnectedEvents,
            'traffic_samples' => $trafficCount,
        ];
    }

    /**
     * Pengecekan ringan tiap 1 menit: status router online/offline + status Netwatch AP/ODP.
     *
     * @return array{success: bool, message: string, netwatch_down: int}
     */
    public function checkRouterAndNetwatch(Router $router): array
    {
        $now = now();
        $previousStatus = $router->last_status;
        $sys = $this->gateway->getSystemInfo($router);

        if (! $sys['success']) {
            $router->update([
                'last_checked_at' => $now,
                'last_status' => 'offline',
                'last_error' => $sys['message'],
            ]);

            $this->sendAlertWithCooldown(
                router: $router,
                type: 'router_offline',
                severity: 'critical',
                message: "Router {$router->name} ({$router->host}) OFFLINE / tidak merespons.\nDetail: {$sys['message']}",
                affectedCount: 1,
            );

            return ['success' => false, 'message' => $sys['message'], 'netwatch_down' => 0];
        }

        $info = $sys['data'] ?? [];
        $router->update([
            'last_checked_at' => $now,
            'last_status' => $sys['simulated'] ? 'simulated' : 'online',
            'last_identity' => $info['identity'] ?? $router->name,
            'last_routeros_version' => $info['version'] ?? $router->last_routeros_version,
            'last_board_name' => $info['board_name'] ?? $router->last_board_name,
            'last_architecture' => $info['architecture'] ?? $router->last_architecture,
            'last_uptime' => $info['uptime'] ?? $router->last_uptime,
            'last_cpu_load' => $info['cpu_load'] ?? $router->last_cpu_load,
            'last_free_memory' => $info['free_memory'] ?? $router->last_free_memory,
            'last_total_memory' => $info['total_memory'] ?? $router->last_total_memory,
            'last_error' => null,
        ]);

        if ($previousStatus === 'offline') {
            $this->sendAlertWithCooldown(
                router: $router,
                type: 'router_recovered',
                severity: 'info',
                message: "Router {$router->name} ({$router->host}) kembali ONLINE.",
                affectedCount: 0,
            );
        }

        $nwRes = $this->gateway->getNetwatch($router);
        $downCount = 0;

        if ($nwRes['success']) {
            foreach ($nwRes['data'] as $item) {
                if (! empty($item['disabled'])) {
                    continue;
                }

                $host = trim((string) ($item['host'] ?? ''));
                if ($host === '') {
                    continue;
                }

                $label = trim((string) ($item['comment'] ?? '')) !== '' ? "{$item['comment']} ({$host})" : $host;
                $status = strtolower((string) ($item['status'] ?? 'unknown'));
                $cacheKey = "netwatch_state:{$router->id}:{$host}";
                $prevHostStatus = Cache::get($cacheKey);

                if ($status === 'down') {
                    $downCount++;
                    $this->sendAlertWithCooldown(
                        router: $router,
                        type: 'netwatch_down',
                        severity: 'critical',
                        message: "Perangkat Netwatch DOWN di {$router->name}: {$label} (sejak {$item['since']}).",
                        affectedCount: 1,
                        cooldownKey: "netwatch_down:{$host}",
                    );
                } elseif ($status === 'up' && $prevHostStatus === 'down') {
                    $this->sendAlertWithCooldown(
                        router: $router,
                        type: 'netwatch_recovered',
                        severity: 'info',
                        message: "Perangkat Netwatch PULIH di {$router->name}: {$label}.",
                        affectedCount: 0,
                        cooldownKey: "netwatch_recovered:{$host}",
                    );
                }

                Cache::put($cacheKey, $status, now()->addDays(7));
            }
        }

        return [
            'success' => true,
            'message' => "Cek router OK, perangkat Netwatch down: {$downCount}.",
            'netwatch_down' => $downCount,
        ];
    }

    /**
     * Buat peringatan ke WhatsApp dan/atau Telegram dengan mekanisme cooldown anti-spam.
     */
    public function sendAlertWithCooldown(
        Router $router,
        string $type,
        string $severity,
        string $message,
        int $affectedCount = 0,
        ?string $cooldownKey = null,
    ): ?RouterAlert {
        $cooldownMinutes = max(1, (int) Setting::getValue('monitoring.alert_cooldown_minutes', 30));

        if ($cooldownKey !== null) {
            $cacheLockKey = "router_alert_cd:{$router->id}:{$cooldownKey}";
            if (Cache::has($cacheLockKey)) {
                return null;
            }
            Cache::put($cacheLockKey, true, now()->addMinutes($cooldownMinutes));
        } else {
            $recentExists = RouterAlert::query()
                ->where('router_id', $router->id)
                ->where('type', $type)
                ->where('created_at', '>=', now()->subMinutes($cooldownMinutes))
                ->exists();

            if ($recentExists) {
                return null;
            }
        }

        $channelsUsed = [];
        $notified = false;

        $ownerPhone = PhoneNormalizer::normalize((string) Setting::getValue('monitoring.owner_whatsapp', ''));
        if ($ownerPhone !== '' && preg_match('/^62\d{8,15}$/', $ownerPhone)) {
            $channelsUsed[] = 'whatsapp';
            try {
                $res = $this->whatsapp->sendText($ownerPhone, $message);
                if (! empty($res['success'])) {
                    $notified = true;
                }
            } catch (Throwable) {
                // Abaikan error WA agar channel lain tetap dicoba
            }
        }

        $telegramChatId = trim((string) Setting::getValue('monitoring.telegram_chat_id', ''));
        if ($telegramChatId !== '' && trim((string) config('services.telegram.bot_token', '')) !== '') {
            $channelsUsed[] = 'telegram';
            if ($this->telegram->send($telegramChatId, $message)) {
                $notified = true;
            }
        }

        return RouterAlert::query()->create([
            'router_id' => $router->id,
            'type' => $type,
            'severity' => $severity,
            'message' => $message,
            'affected_count' => $affectedCount,
            'channel' => ! empty($channelsUsed) ? implode('+', $channelsUsed) : 'whatsapp',
            'notified' => $notified,
            'created_at' => now(),
        ]);
    }

    /**
     * Ekspor konfigurasi router, enkripsi dengan APP_KEY, lalu simpan pada disk privat.
     */
    public function backupRouter(Router $router, ?User $actor = null): RouterBackup
    {
        $res = $this->gateway->exportConfig($router);

        if (! $res['success'] || empty($res['content'])) {
            return RouterBackup::query()->create([
                'router_id' => $router->id,
                'filename' => '-',
                'storage_path' => '',
                'size_bytes' => 0,
                'checksum_sha256' => null,
                'simulated' => (bool) ($res['simulated'] ?? false),
                'status' => 'failed',
                'error_message' => $res['message'] ?? 'Gagal mengekspor konfigurasi.',
                'created_by' => $actor?->id,
                'created_at' => now(),
            ]);
        }

        $content = $res['content'];
        $filename = $res['filename'] ?: ('backup-'.str($router->name)->slug('-').'-'.now()->format('Ymd-His').'.rsc');
        $storagePath = "router-backups/{$router->id}/{$filename}.enc";
        $encrypted = Crypt::encryptString($content);

        Storage::disk('local')->put($storagePath, $encrypted);

        $backup = RouterBackup::query()->create([
            'router_id' => $router->id,
            'filename' => $filename,
            'storage_path' => $storagePath,
            'size_bytes' => strlen($content),
            'checksum_sha256' => hash('sha256', $content),
            'simulated' => (bool) $res['simulated'],
            'status' => 'success',
            'error_message' => null,
            'created_by' => $actor?->id,
            'created_at' => now(),
        ]);

        $this->pruneOldBackups($router);

        return $backup;
    }

    public function decryptBackup(RouterBackup $backup): string
    {
        $encrypted = Storage::disk('local')->get($backup->storage_path);

        return Crypt::decryptString((string) $encrypted);
    }

    public function pruneOldBackups(Router $router): int
    {
        $retentionDays = max(1, (int) Setting::getValue('monitoring.backup_retention_days', 30));
        $old = RouterBackup::query()
            ->where('router_id', $router->id)
            ->where('created_at', '<', now()->subDays($retentionDays))
            ->get();

        $deleted = 0;
        foreach ($old as $item) {
            if ($item->storage_path !== '' && Storage::disk('local')->exists($item->storage_path)) {
                Storage::disk('local')->delete($item->storage_path);
            }
            $item->delete();
            $deleted++;
        }

        return $deleted;
    }

    public function pruneOldSamples(int $days = 30): int
    {
        $cutoff = now()->subDays(max(1, $days));

        return RouterTrafficSample::query()->where('sampled_at', '<', $cutoff)->delete()
            + CustomerTrafficSample::query()->where('sampled_at', '<', $cutoff)->delete();
    }
}
