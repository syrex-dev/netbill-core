<?php

namespace App\Services\MikroTik;

use App\Contracts\RouterGateway;
use App\Models\Router;
use App\Models\Setting;
use Throwable;

class FakeRouterGateway implements RouterGateway
{
    public bool $shouldFail = false;

    public bool $simulateResponses = true;

    public string $failureMessage = 'Simulasi gagal terhubung ke router.';

    /** @var list<array{action: string, router_id: int, pppoe_username: ?string, profile: ?string}> */
    public array $commands = [];

    /** @var list<array<string, mixed>>|null */
    public ?array $customInterfaces = null;

    /** @var list<array<string, mixed>>|null */
    public ?array $customSessions = null;

    /** @var list<array<string, mixed>>|null */
    public ?array $customNetwatch = null;

    public function testConnection(Router $router): array
    {
        $this->commands[] = [
            'action' => 'test_connection',
            'router_id' => $router->id,
            'pppoe_username' => null,
            'profile' => null,
        ];

        if ($this->shouldFail) {
            return [
                'success' => false,
                'simulated' => true,
                'message' => $this->failureMessage,
            ];
        }

        return [
            'success' => true,
            'simulated' => true,
            'identity' => $router->name,
            'message' => "Mode simulasi: koneksi ke {$router->name} ({$router->host}:{$router->port}) berhasil disimulasikan.",
        ];
    }

    public function getSystemInfo(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Data sistem router (mode simulasi).',
            'data' => [
                'identity' => $router->name,
                'version' => '7.20.7 (long-term)',
                'board_name' => 'RB5009UG+S+',
                'architecture' => 'arm64',
                'uptime' => '14d 6h 22m 11s',
                'cpu_load' => 12,
                'free_memory' => 786432000,
                'total_memory' => 1073741824,
            ],
        ];
    }

    public function getInterfaces(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        if ($this->customInterfaces !== null) {
            return [
                'success' => true,
                'simulated' => true,
                'message' => 'Daftar interface (mode simulasi).',
                'data' => $this->customInterfaces,
            ];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar interface (mode simulasi).',
            'data' => [
                ['name' => 'ether1-WAN', 'type' => 'ether', 'running' => true, 'disabled' => false, 'rx_byte' => 128492034100, 'tx_byte' => 45210948200, 'comment' => 'Uplink ISP'],
                ['name' => 'sfp-sfpplus1-OLT', 'type' => 'ether', 'running' => true, 'disabled' => false, 'rx_byte' => 44810203000, 'tx_byte' => 126901230000, 'comment' => 'Ke OLT HSGQ'],
                ['name' => 'wg-tantricell', 'type' => 'wg', 'running' => true, 'disabled' => false, 'rx_byte' => 15482000, 'tx_byte' => 18294000, 'comment' => 'VPN VPS'],
                ['name' => '<pppoe-slamet_ga>', 'type' => 'pppoe-in', 'running' => true, 'disabled' => false, 'rx_byte' => 1850000000, 'tx_byte' => 6420000000, 'comment' => ''],
                ['name' => '<pppoe-siti_ga>', 'type' => 'pppoe-in', 'running' => true, 'disabled' => false, 'rx_byte' => 920000000, 'tx_byte' => 3150000000, 'comment' => ''],
            ],
        ];
    }

    public function getPppoeProfiles(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar profil PPPoE (mode simulasi).',
            'data' => [
                ['name' => 'profile-10m', 'local_address' => '10.10.0.1', 'remote_address' => 'pool-pppoe', 'rate_limit' => '10M/10M'],
                ['name' => 'profile-20m', 'local_address' => '10.10.0.1', 'remote_address' => 'pool-pppoe', 'rate_limit' => '20M/20M'],
                ['name' => 'isolir', 'local_address' => '10.20.0.1', 'remote_address' => 'pool-isolir', 'rate_limit' => '256k/256k'],
            ],
        ];
    }

    public function getPppoeSecrets(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        $prefix = $router->managed_comment_prefix ?: 'TantriCell';
        $secrets = [
            ['name' => 'slamet_ga', 'profile' => 'profile-20m', 'service' => 'pppoe', 'disabled' => false, 'comment' => "{$prefix}:PLG-0001", 'last_logged_out' => '2026-12-30 14:22:10'],
            ['name' => 'siti_ga', 'profile' => 'profile-10m', 'service' => 'pppoe', 'disabled' => false, 'comment' => "{$prefix}:PLG-0002", 'last_logged_out' => '2026-12-31 06:15:44'],
            ['name' => 'manual_winbox', 'profile' => 'profile-20m', 'service' => 'pppoe', 'disabled' => false, 'comment' => 'Dibuat manual di Winbox', 'last_logged_out' => '2026-12-29 22:01:03'],
        ];

        $byName = [];
        foreach ($secrets as $row) {
            $byName[$row['name']] = $row;
        }

        try {
            $extras = Setting::getValue('mikrotik.simulated_secrets', []);
            if (is_array($extras)) {
                foreach ($extras as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $name = trim((string) ($item['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    // Jangan pernah menyertakan kolom password
                    unset($item['password']);
                    $byName[$name] = $item;
                }
            }
        } catch (Throwable) {
            // Abaikan bila tabel settings belum tersedia
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar PPPoE secret (mode simulasi).',
            'data' => array_values($byName),
        ];
    }

    public function getActiveSessions(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        if ($this->customSessions !== null) {
            return [
                'success' => true,
                'simulated' => true,
                'message' => 'Daftar sesi aktif (mode simulasi).',
                'data' => $this->customSessions,
            ];
        }

        $sessions = [
            ['name' => 'slamet_ga', 'address' => '10.10.0.12', 'uptime' => '3d 4h 12m', 'caller_id' => 'AA:BB:CC:DD:EE:01', 'service' => 'pppoe'],
            ['name' => 'siti_ga', 'address' => '10.10.0.15', 'uptime' => '1d 18h 5m', 'caller_id' => 'AA:BB:CC:DD:EE:02', 'service' => 'pppoe'],
        ];

        $byName = [];
        foreach ($sessions as $row) {
            $byName[$row['name']] = $row;
        }

        try {
            $extras = Setting::getValue('mikrotik.simulated_sessions', []);
            if (is_array($extras)) {
                foreach ($extras as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $name = trim((string) ($item['name'] ?? ''));
                    if ($name !== '') {
                        $byName[$name] = $item;
                    }
                }
            }
        } catch (Throwable) {
            // Abaikan bila tabel settings belum tersedia
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar sesi aktif (mode simulasi).',
            'data' => array_values($byName),
        ];
    }

    public function isolate(Router $router, string $pppoeUsername, string $isolationProfile): array
    {
        $this->commands[] = [
            'action' => 'isolate',
            'router_id' => $router->id,
            'pppoe_username' => $pppoeUsername,
            'profile' => $isolationProfile,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => $this->simulateResponses, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => $this->simulateResponses,
            'message' => $this->simulateResponses
                ? "Mode simulasi: PPPoE '{$pppoeUsername}' dipindahkan ke profil '{$isolationProfile}' (router asli tidak diubah)."
                : "Isolir berhasil: '{$pppoeUsername}' -> profil '{$isolationProfile}'.",
        ];
    }

    public function unisolate(Router $router, string $pppoeUsername, string $packageProfile): array
    {
        $this->commands[] = [
            'action' => 'unisolate',
            'router_id' => $router->id,
            'pppoe_username' => $pppoeUsername,
            'profile' => $packageProfile,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => $this->simulateResponses, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => $this->simulateResponses,
            'message' => $this->simulateResponses
                ? "Mode simulasi: PPPoE '{$pppoeUsername}' dikembalikan ke profil '{$packageProfile}' (router asli tidak diubah)."
                : "Buka isolir berhasil: '{$pppoeUsername}' -> profil '{$packageProfile}'.",
        ];
    }

    public function createPppoeSecret(Router $router, string $username, string $password, string $profile, string $comment): array
    {
        $this->commands[] = [
            'action' => 'create_secret',
            'router_id' => $router->id,
            'pppoe_username' => $username,
            'profile' => $profile,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: PPPoE secret '{$username}' dibuat dengan profil '{$profile}' ({$comment}).",
        ];
    }

    public function updatePppoeSecretProfile(Router $router, string $username, string $profile, string $managedCommentPrefix): array
    {
        $this->commands[] = [
            'action' => 'update_profile',
            'router_id' => $router->id,
            'pppoe_username' => $username,
            'profile' => $profile,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: profil PPPoE '{$username}' diubah menjadi '{$profile}'.",
        ];
    }

    public function setPppoeSecretDisabled(Router $router, string $username, bool $disabled, string $managedCommentPrefix): array
    {
        $this->commands[] = [
            'action' => $disabled ? 'disable_secret' : 'enable_secret',
            'router_id' => $router->id,
            'pppoe_username' => $username,
            'profile' => null,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        $label = $disabled ? 'dinonaktifkan' : 'diaktifkan';

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: PPPoE secret '{$username}' {$label} (tidak dihapus).",
        ];
    }

    public function exportConfig(Router $router): array
    {
        $this->commands[] = [
            'action' => 'export_config',
            'router_id' => $router->id,
            'pppoe_username' => null,
            'profile' => null,
        ];

        if ($this->shouldFail) {
            return [
                'success' => false,
                'simulated' => true,
                'message' => $this->failureMessage,
                'content' => null,
                'filename' => null,
            ];
        }

        $now = now()->format('Y-m-d H:i:s');
        $content = "# RouterOS 7.20.7 (long-term) - SIMULASI EXPORT TantriCell\n"
            ."# Router: {$router->name} ({$router->host})\n"
            ."# Waktu: {$now}\n"
            ."/system identity set name=\"{$router->name}\"\n"
            ."/ppp profile add name=profile-10m rate-limit=10M/10M\n"
            ."/ppp profile add name=profile-20m rate-limit=20M/20M\n"
            ."/ppp profile add name=isolir rate-limit=256k/256k\n";

        $filename = 'backup-'.str($router->name)->slug('-').'-'.now()->format('Ymd-His').'.rsc';

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Backup konfigurasi disimulasikan (mode simulasi).',
            'content' => $content,
            'filename' => $filename,
        ];
    }

    public function createHotspotUser(Router $router, string $username, string $password, string $profile, string $uptimeLimit, string $comment): array
    {
        $this->commands[] = [
            'action' => 'create_hotspot_user',
            'router_id' => $router->id,
            'pppoe_username' => $username,
            'profile' => $profile,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: user hotspot '{$username}' dibuat (profil '{$profile}', limit {$uptimeLimit}).",
        ];
    }

    public function disableHotspotUser(Router $router, string $username, string $managedCommentPrefix): array
    {
        $this->commands[] = [
            'action' => 'disable_hotspot_user',
            'router_id' => $router->id,
            'pppoe_username' => $username,
            'profile' => null,
        ];

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: user hotspot '{$username}' dinonaktifkan (tidak dihapus).",
        ];
    }

    public function getSystemHealth(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Data kesehatan router (mode simulasi).',
            'data' => [
                ['name' => 'cpu-temperature', 'value' => '44', 'type' => 'C'],
                ['name' => 'jack-voltage', 'value' => '24.1', 'type' => 'V'],
                ['name' => '2pin-voltage', 'value' => '0', 'type' => 'V'],
                ['name' => 'poe-in-voltage', 'value' => '0', 'type' => 'V'],
            ],
        ];
    }

    public function getSimpleQueues(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar Simple Queue (mode simulasi).',
            'data' => [
                ['name' => 'slamet_ga', 'target' => '10.10.0.12/32', 'max_limit' => '20M/20M', 'rate' => '1.8M/8.4M', 'bytes' => '1850000000/6420000000', 'disabled' => false, 'comment' => ''],
                ['name' => 'siti_ga', 'target' => '10.10.0.15/32', 'max_limit' => '10M/10M', 'rate' => '512k/3.2M', 'bytes' => '920000000/3150000000', 'disabled' => false, 'comment' => ''],
            ],
        ];
    }

    public function getHotspotActive(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar sesi aktif Hotspot (mode simulasi).',
            'data' => [
                ['user' => 'TC88K2M1', 'address' => '10.30.0.14', 'mac_address' => '12:34:56:78:9A:BC', 'uptime' => '1h 12m 30s', 'bytes_in' => 42000000, 'bytes_out' => 318000000, 'server' => 'hotspot1'],
                ['user' => 'TC55P9L4', 'address' => '10.30.0.21', 'mac_address' => '12:34:56:78:9A:DF', 'uptime' => '24m 10s', 'bytes_in' => 11000000, 'bytes_out' => 89000000, 'server' => 'hotspot1'],
            ],
        ];
    }

    public function getDhcpLeases(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar DHCP Lease (mode simulasi).',
            'data' => [
                ['address' => '10.30.0.14', 'mac_address' => '12:34:56:78:9A:BC', 'host_name' => 'Android-Budi', 'status' => 'bound', 'server' => 'dhcp-hotspot', 'expires_after' => '45m12s', 'comment' => '', 'dynamic' => true],
                ['address' => '192.168.88.10', 'mac_address' => 'D4:CA:6D:11:22:33', 'host_name' => 'AP-RT01', 'status' => 'bound', 'server' => 'dhcp-mgmt', 'expires_after' => 'static', 'comment' => 'AP RT 01', 'dynamic' => false],
            ],
        ];
    }

    public function getNetwatch(Router $router): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        if ($this->customNetwatch !== null) {
            return ['success' => true, 'simulated' => true, 'message' => 'Daftar Netwatch (mode simulasi).', 'data' => $this->customNetwatch];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar Netwatch (mode simulasi).',
            'data' => [
                ['host' => '192.168.88.10', 'type' => 'icmp', 'status' => 'up', 'since' => '2026-12-30 08:11:02', 'comment' => 'AP-RT01 Masjid', 'disabled' => false],
                ['host' => '192.168.88.11', 'type' => 'icmp', 'status' => 'up', 'since' => '2026-12-30 08:11:05', 'comment' => 'OLT HSGQ', 'disabled' => false],
            ],
        ];
    }

    public function getRouterLogs(Router $router, int $limit = 100): array
    {
        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Log router (mode simulasi).',
            'data' => array_slice([
                ['time' => now()->format('H:i:s'), 'topics' => 'pppoe,ppp,info', 'message' => 'slamet_ga logged in, 10.10.0.12'],
                ['time' => now()->subMinutes(2)->format('H:i:s'), 'topics' => 'hotspot,info,debug', 'message' => 'TC88K2M1 (10.30.0.14): logged in'],
                ['time' => now()->subMinutes(5)->format('H:i:s'), 'topics' => 'dhcp,info', 'message' => 'dhcp-hotspot assigned 10.30.0.21 for 12:34:56:78:9A:DF'],
                ['time' => now()->subMinutes(12)->format('H:i:s'), 'topics' => 'system,warning', 'message' => 'simulasi peringatan suhu normal 44C'],
            ], 0, max(1, $limit)),
        ];
    }

    public function pingFromRouter(Router $router, string $target, int $count = 4): array
    {
        $target = trim($target);
        if (! MikroTikRouterGateway::isValidPingTarget($target)) {
            return [
                'success' => false,
                'simulated' => true,
                'message' => 'Target ping harus berupa alamat IP atau nama host yang valid.',
                'data' => [],
            ];
        }

        if ($this->shouldFail) {
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage, 'data' => []];
        }

        $count = max(1, min(5, $count));
        $replies = [];
        for ($i = 1; $i <= $count; $i++) {
            $replies[] = [
                'seq' => $i - 1,
                'host' => $target,
                'size' => 56,
                'ttl' => 57,
                'time' => ($i + 10).'ms',
                'status' => 'ok',
            ];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: ping ke {$target} ({$count}/{$count} diterima, packet loss 0%).",
            'data' => [
                'target' => $target,
                'sent' => $count,
                'received' => $count,
                'packet_loss' => 0,
                'avg_rtt' => '12ms',
                'replies' => $replies,
            ],
        ];
    }
}
