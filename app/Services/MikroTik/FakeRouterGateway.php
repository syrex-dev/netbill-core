<?php

namespace App\Services\MikroTik;

use App\Contracts\RouterGateway;
use App\Models\Router;

class FakeRouterGateway implements RouterGateway
{
    public bool $shouldFail = false;

    public string $failureMessage = 'Simulasi gagal terhubung ke router.';

    /** @var list<array{action: string, router_id: int, pppoe_username: ?string, profile: ?string}> */
    public array $commands = [];

    /** @var list<array<string, mixed>>|null */
    public ?array $customInterfaces = null;

    /** @var list<array<string, mixed>>|null */
    public ?array $customSessions = null;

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

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar PPPoE secret (mode simulasi).',
            'data' => [
                ['name' => 'slamet_ga', 'profile' => 'profile-20m', 'service' => 'pppoe', 'disabled' => false, 'comment' => "{$prefix}:PLG-0001"],
                ['name' => 'siti_ga', 'profile' => 'profile-10m', 'service' => 'pppoe', 'disabled' => false, 'comment' => "{$prefix}:PLG-0002"],
                ['name' => 'manual_winbox', 'profile' => 'profile-20m', 'service' => 'pppoe', 'disabled' => false, 'comment' => 'Dibuat manual di Winbox'],
            ],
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

        return [
            'success' => true,
            'simulated' => true,
            'message' => 'Daftar sesi aktif (mode simulasi).',
            'data' => [
                ['name' => 'slamet_ga', 'address' => '10.10.0.12', 'uptime' => '3d 4h 12m', 'caller_id' => 'AA:BB:CC:DD:EE:01', 'service' => 'pppoe'],
                ['name' => 'siti_ga', 'address' => '10.10.0.15', 'uptime' => '1d 18h 5m', 'caller_id' => 'AA:BB:CC:DD:EE:02', 'service' => 'pppoe'],
            ],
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
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: PPPoE '{$pppoeUsername}' dipindahkan ke profil '{$isolationProfile}' (router asli tidak diubah).",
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
            return ['success' => false, 'simulated' => true, 'message' => $this->failureMessage];
        }

        return [
            'success' => true,
            'simulated' => true,
            'message' => "Mode simulasi: PPPoE '{$pppoeUsername}' dikembalikan ke profil '{$packageProfile}' (router asli tidak diubah).",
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
        $content = "# RouterOS 7.20.7 (long-term) — SIMULASI EXPORT TantriCell\n"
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
}
