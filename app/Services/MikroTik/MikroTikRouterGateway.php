<?php

namespace App\Services\MikroTik;

use App\Contracts\RouterGateway;
use App\Models\Router;
use App\Models\Setting;
use RouterOS\Client;
use RouterOS\Config;
use RouterOS\Query;
use Throwable;

class MikroTikRouterGateway implements RouterGateway
{
    public function isSimulationMode(): bool
    {
        return (bool) Setting::getValue('mikrotik.simulation_mode', (bool) env('MIKROTIK_SIMULATION_MODE', true));
    }

    public function testConnection(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->testConnection($router);
        }

        try {
            $client = $this->makeClient($router);
            $response = $client->query(new Query('/system/identity/print'))->read();
            $identity = $response[0]['name'] ?? $router->name;

            return [
                'success' => true,
                'simulated' => false,
                'identity' => $identity,
                'message' => "Terhubung ke router '{$identity}'.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
            ];
        }
    }

    public function getSystemInfo(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->getSystemInfo($router);
        }

        try {
            $client = $this->makeClient($router);
            $identityRes = $client->query(new Query('/system/identity/print'))->read();
            $resourceRes = $client->query(new Query('/system/resource/print'))->read();

            $res = $resourceRes[0] ?? [];

            return [
                'success' => true,
                'simulated' => false,
                'message' => 'Berhasil membaca informasi sistem router.',
                'data' => [
                    'identity' => $identityRes[0]['name'] ?? $router->name,
                    'version' => $res['version'] ?? '-',
                    'board_name' => $res['board-name'] ?? '-',
                    'architecture' => $res['architecture-name'] ?? '-',
                    'uptime' => $res['uptime'] ?? '-',
                    'cpu_load' => isset($res['cpu-load']) ? (int) $res['cpu-load'] : null,
                    'free_memory' => isset($res['free-memory']) ? (int) $res['free-memory'] : null,
                    'total_memory' => isset($res['total-memory']) ? (int) $res['total-memory'] : null,
                ],
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
                'data' => [],
            ];
        }
    }

    public function getInterfaces(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->getInterfaces($router);
        }

        try {
            $rows = $this->makeClient($router)->query(new Query('/interface/print'))->read();
            $data = array_map(fn (array $row): array => [
                'name' => (string) ($row['name'] ?? '-'),
                'type' => (string) ($row['type'] ?? '-'),
                'running' => ($row['running'] ?? 'false') === 'true',
                'disabled' => ($row['disabled'] ?? 'false') === 'true',
                'rx_byte' => isset($row['rx-byte']) ? (int) $row['rx-byte'] : 0,
                'tx_byte' => isset($row['tx-byte']) ? (int) $row['tx-byte'] : 0,
                'comment' => (string) ($row['comment'] ?? ''),
            ], $rows);

            return ['success' => true, 'simulated' => false, 'message' => 'Berhasil membaca daftar interface.', 'data' => $data];
        } catch (Throwable $e) {
            return ['success' => false, 'simulated' => false, 'message' => RouterErrorTranslator::translate($e), 'data' => []];
        }
    }

    public function getPppoeProfiles(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->getPppoeProfiles($router);
        }

        try {
            $rows = $this->makeClient($router)->query(new Query('/ppp/profile/print'))->read();
            $data = array_map(fn (array $row): array => [
                'name' => (string) ($row['name'] ?? '-'),
                'local_address' => (string) ($row['local-address'] ?? '-'),
                'remote_address' => (string) ($row['remote-address'] ?? '-'),
                'rate_limit' => (string) ($row['rate-limit'] ?? '-'),
            ], $rows);

            return ['success' => true, 'simulated' => false, 'message' => 'Berhasil membaca profil PPPoE.', 'data' => $data];
        } catch (Throwable $e) {
            return ['success' => false, 'simulated' => false, 'message' => RouterErrorTranslator::translate($e), 'data' => []];
        }
    }

    public function getPppoeSecrets(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->getPppoeSecrets($router);
        }

        try {
            $rows = $this->makeClient($router)->query(new Query('/ppp/secret/print'))->read();
            $data = array_map(fn (array $row): array => [
                'name' => (string) ($row['name'] ?? '-'),
                'profile' => (string) ($row['profile'] ?? '-'),
                'service' => (string) ($row['service'] ?? 'any'),
                'disabled' => ($row['disabled'] ?? 'false') === 'true',
                'comment' => (string) ($row['comment'] ?? ''),
            ], $rows);

            return ['success' => true, 'simulated' => false, 'message' => 'Berhasil membaca PPPoE secret.', 'data' => $data];
        } catch (Throwable $e) {
            return ['success' => false, 'simulated' => false, 'message' => RouterErrorTranslator::translate($e), 'data' => []];
        }
    }

    public function getActiveSessions(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->getActiveSessions($router);
        }

        try {
            $rows = $this->makeClient($router)->query(new Query('/ppp/active/print'))->read();
            $data = array_map(fn (array $row): array => [
                'name' => (string) ($row['name'] ?? '-'),
                'address' => (string) ($row['address'] ?? '-'),
                'uptime' => (string) ($row['uptime'] ?? '-'),
                'caller_id' => (string) ($row['caller-id'] ?? '-'),
                'service' => (string) ($row['service'] ?? 'pppoe'),
            ], $rows);

            return ['success' => true, 'simulated' => false, 'message' => 'Berhasil membaca sesi aktif PPPoE.', 'data' => $data];
        } catch (Throwable $e) {
            return ['success' => false, 'simulated' => false, 'message' => RouterErrorTranslator::translate($e), 'data' => []];
        }
    }

    public function isolate(Router $router, string $pppoeUsername, string $isolationProfile): array
    {
        if ($this->isSimulationMode()) {
            return [
                'success' => true,
                'simulated' => true,
                'message' => "Mode simulasi aktif: isolir '{$pppoeUsername}' -> profil '{$isolationProfile}' dicatat tanpa mengubah router asli.",
            ];
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Perintah isolir ditolak demi keamanan.",
            ];
        }

        return $this->setPppoeProfile($router, $pppoeUsername, $isolationProfile, 'Isolir');
    }

    public function unisolate(Router $router, string $pppoeUsername, string $packageProfile): array
    {
        if ($this->isSimulationMode()) {
            return [
                'success' => true,
                'simulated' => true,
                'message' => "Mode simulasi aktif: buka isolir '{$pppoeUsername}' -> profil '{$packageProfile}' dicatat tanpa mengubah router asli.",
            ];
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Perintah buka isolir ditolak demi keamanan.",
            ];
        }

        return $this->setPppoeProfile($router, $pppoeUsername, $packageProfile, 'Buka isolir');
    }

    public function createPppoeSecret(Router $router, string $username, string $password, string $profile, string $comment): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->createPppoeSecret($router, $username, $password, $profile, $comment);
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Pembuatan secret ditolak.",
            ];
        }

        try {
            $client = $this->makeClient($router);
            $existing = $client->query((new Query('/ppp/secret/print'))->where('name', $username))->read();
            if (! empty($existing[0]['.id'])) {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => "PPPoE secret '{$username}' sudah ada di router. Tidak ditimpa otomatis demi keamanan.",
                ];
            }

            $query = (new Query('/ppp/secret/add'))
                ->equal('name', $username)
                ->equal('password', $password)
                ->equal('service', 'pppoe')
                ->equal('profile', $profile)
                ->equal('comment', $comment);
            $client->query($query)->read();

            return [
                'success' => true,
                'simulated' => false,
                'message' => "PPPoE secret '{$username}' berhasil dibuat dengan profil '{$profile}'.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
            ];
        }
    }

    public function updatePppoeSecretProfile(Router $router, string $username, string $profile, string $managedCommentPrefix): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->updatePppoeSecretProfile($router, $username, $profile, $managedCommentPrefix);
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Perubahan profil ditolak.",
            ];
        }

        return $this->setPppoeProfile($router, $username, $profile, 'Ganti profil', $managedCommentPrefix);
    }

    public function setPppoeSecretDisabled(Router $router, string $username, bool $disabled, string $managedCommentPrefix): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->setPppoeSecretDisabled($router, $username, $disabled, $managedCommentPrefix);
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Perubahan status secret ditolak.",
            ];
        }

        try {
            $client = $this->makeClient($router);
            $secrets = $client->query((new Query('/ppp/secret/print'))->where('name', $username))->read();
            if (empty($secrets[0]['.id'])) {
                return ['success' => false, 'simulated' => false, 'message' => "PPPoE secret '{$username}' tidak ditemukan di router."];
            }

            $comment = (string) ($secrets[0]['comment'] ?? '');
            if ($managedCommentPrefix !== '' && ! str_starts_with($comment, $managedCommentPrefix)) {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => "Secret '{$username}' tidak memiliki penanda '{$managedCommentPrefix}' (dikelola manual di Winbox). Tidak diubah.",
                ];
            }

            $client->query(
                (new Query('/ppp/secret/set'))
                    ->equal('.id', $secrets[0]['.id'])
                    ->equal('disabled', $disabled ? 'yes' : 'no')
            )->read();

            if ($disabled) {
                $actives = $client->query((new Query('/ppp/active/print'))->where('name', $username))->read();
                foreach ($actives as $active) {
                    if (! empty($active['.id'])) {
                        $client->query((new Query('/ppp/active/remove'))->equal('.id', $active['.id']))->read();
                    }
                }
            }

            return [
                'success' => true,
                'simulated' => false,
                'message' => "PPPoE secret '{$username}' ".($disabled ? 'dinonaktifkan' : 'diaktifkan').'.',
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'simulated' => false, 'message' => RouterErrorTranslator::translate($e)];
        }
    }

    public function exportConfig(Router $router): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->exportConfig($router);
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Perintah /export di RouterOS v7 memerlukan izin menulis file sementara di router.",
                'content' => null,
                'filename' => null,
            ];
        }

        $tempBase = 'tantricell-export-tmp';
        $tempFile = $tempBase.'.rsc';
        $tempFileId = null;
        $client = null;

        try {
            $client = $this->makeClient($router);
            $client->query((new Query('/export'))->equal('file', $tempBase))->read();

            sleep(1);

            $files = $client->query((new Query('/file/print'))->where('name', $tempFile))->read();
            if (empty($files[0])) {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => "File export sementara '{$tempFile}' tidak ditemukan di router. Pastikan user API memiliki izin write/read.",
                    'content' => null,
                    'filename' => null,
                ];
            }

            $tempFileId = $files[0]['.id'] ?? null;
            $content = (string) ($files[0]['contents'] ?? '');

            if ($content === '') {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => 'RouterOS API mengembalikan isi file export kosong (ukuran melebihi batas baca API). Gunakan backup via SSH/SFTP untuk file besar.',
                    'content' => null,
                    'filename' => null,
                ];
            }

            $filename = 'backup-'.str($router->name)->slug('-').'-'.now()->format('Ymd-His').'.rsc';

            return [
                'success' => true,
                'simulated' => false,
                'message' => 'Berhasil mengekspor konfigurasi router (.rsc tanpa data sensitif).',
                'content' => $content,
                'filename' => $filename,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
                'content' => null,
                'filename' => null,
            ];
        } finally {
            if ($client !== null && $tempFileId !== null) {
                try {
                    $client->query((new Query('/file/remove'))->equal('.id', $tempFileId))->read();
                } catch (Throwable) {
                    // Jangan gagalkan backup bila penghapusan file sementara gagal
                }
            }
        }
    }

    public function createHotspotUser(Router $router, string $username, string $password, string $profile, string $uptimeLimit, string $comment): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->createHotspotUser($router, $username, $password, $profile, $uptimeLimit, $comment);
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Pembuatan voucher hotspot ditolak.",
            ];
        }

        try {
            $client = $this->makeClient($router);
            $existing = $client->query((new Query('/ip/hotspot/user/print'))->where('name', $username))->read();
            if (! empty($existing[0]['.id'])) {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => "User hotspot '{$username}' sudah ada di router. Tidak ditimpa otomatis.",
                ];
            }

            $query = (new Query('/ip/hotspot/user/add'))
                ->equal('name', $username)
                ->equal('password', $password)
                ->equal('profile', $profile)
                ->equal('limit-uptime', $uptimeLimit)
                ->equal('comment', $comment);
            $client->query($query)->read();

            return [
                'success' => true,
                'simulated' => false,
                'message' => "User hotspot '{$username}' berhasil dibuat di router.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
            ];
        }
    }

    public function disableHotspotUser(Router $router, string $username, string $managedCommentPrefix): array
    {
        if ($this->isSimulationMode()) {
            return (new FakeRouterGateway)->disableHotspotUser($router, $username, $managedCommentPrefix);
        }

        if ($router->read_only) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => "Router '{$router->name}' berada dalam mode BACA SAJA (read-only). Penonaktifan voucher hotspot ditolak.",
            ];
        }

        try {
            $client = $this->makeClient($router);
            $users = $client->query((new Query('/ip/hotspot/user/print'))->where('name', $username))->read();
            if (empty($users[0]['.id'])) {
                return ['success' => false, 'simulated' => false, 'message' => "User hotspot '{$username}' tidak ditemukan di router."];
            }

            $comment = (string) ($users[0]['comment'] ?? '');
            if ($managedCommentPrefix !== '' && ! str_starts_with($comment, $managedCommentPrefix)) {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => "User hotspot '{$username}' tidak memiliki penanda '{$managedCommentPrefix}' (manual Winbox). Tidak diubah.",
                ];
            }

            $client->query(
                (new Query('/ip/hotspot/user/set'))
                    ->equal('.id', $users[0]['.id'])
                    ->equal('disabled', 'yes')
            )->read();

            return [
                'success' => true,
                'simulated' => false,
                'message' => "User hotspot '{$username}' berhasil dinonaktifkan.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
            ];
        }
    }

    /**
     * @return array{success: bool, simulated: bool, message: string}
     */
    private function setPppoeProfile(Router $router, string $pppoeUsername, string $profile, string $label, ?string $requiredPrefix = null): array
    {
        try {
            $client = $this->makeClient($router);

            $secretQuery = (new Query('/ppp/secret/print'))
                ->where('name', $pppoeUsername);
            $secrets = $client->query($secretQuery)->read();

            if (empty($secrets[0]['.id'])) {
                return [
                    'success' => false,
                    'simulated' => false,
                    'message' => "PPPoE secret '{$pppoeUsername}' tidak ditemukan di router {$router->name}.",
                ];
            }

            if ($requiredPrefix !== null && $requiredPrefix !== '') {
                $comment = (string) ($secrets[0]['comment'] ?? '');
                if (! str_starts_with($comment, $requiredPrefix)) {
                    return [
                        'success' => false,
                        'simulated' => false,
                        'message' => "Secret '{$pppoeUsername}' tidak memiliki penanda '{$requiredPrefix}' (bukan dikelola TantriCell). Tidak diubah.",
                    ];
                }
            }

            $setQuery = (new Query('/ppp/secret/set'))
                ->equal('.id', $secrets[0]['.id'])
                ->equal('profile', $profile);
            $client->query($setQuery)->read();

            $activeQuery = (new Query('/ppp/active/print'))
                ->where('name', $pppoeUsername);
            $actives = $client->query($activeQuery)->read();
            foreach ($actives as $active) {
                if (! empty($active['.id'])) {
                    $client->query((new Query('/ppp/active/remove'))->equal('.id', $active['.id']))->read();
                }
            }

            return [
                'success' => true,
                'simulated' => false,
                'message' => "{$label} berhasil: '{$pppoeUsername}' -> profil '{$profile}'.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'message' => RouterErrorTranslator::translate($e),
            ];
        }
    }

    private function makeClient(Router $router): Client
    {
        $sslOptions = [
            'verify_peer' => (bool) $router->verify_ssl,
            'verify_peer_name' => (bool) $router->verify_ssl,
            'allow_self_signed' => ! (bool) $router->verify_ssl,
            'ciphers' => 'ADH:ALL',
        ];

        $config = new Config([
            'host' => $router->host,
            'user' => $router->username,
            'pass' => (string) $router->password,
            'port' => (int) $router->port,
            'ssl' => (bool) $router->use_ssl,
            'ssl_options' => $sslOptions,
            'timeout' => 8,
            'socket_timeout' => 15,
            'attempts' => 2,
            'delay' => 1,
            'throw_timeout_exception' => false,
        ]);

        return new Client($config);
    }
}
