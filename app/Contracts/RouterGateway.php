<?php

namespace App\Contracts;

use App\Models\Router;

interface RouterGateway
{
    /**
     * Uji koneksi ke router MikroTik.
     *
     * @return array{success: bool, simulated: bool, message: string, identity?: ?string}
     */
    public function testConnection(Router $router): array;

    /**
     * Baca informasi sistem router (uptime, CPU, memori, versi, board, arsitektur).
     *
     * @return array{success: bool, simulated: bool, message: string, data: array<string, mixed>}
     */
    public function getSystemInfo(Router $router): array;

    /**
     * Baca daftar interface router.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getInterfaces(Router $router): array;

    /**
     * Baca daftar profil PPPoE.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getPppoeProfiles(Router $router): array;

    /**
     * Baca daftar PPPoE secret.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getPppoeSecrets(Router $router): array;

    /**
     * Baca daftar sesi aktif PPPoE.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getActiveSessions(Router $router): array;

    /**
     * Isolir PPPoE secret dengan memindahkan profil ke profil isolir dan memutus sesi aktif.
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function isolate(Router $router, string $pppoeUsername, string $isolationProfile): array;

    /**
     * Buka isolir PPPoE secret dengan mengembalikan profil ke profil paket dan memutus sesi aktif.
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function unisolate(Router $router, string $pppoeUsername, string $packageProfile): array;

    /**
     * Buat PPPoE secret baru yang dikelola aplikasi (dengan penanda comment prefix).
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function createPppoeSecret(Router $router, string $username, string $password, string $profile, string $comment): array;

    /**
     * Ubah profil PPPoE secret yang dikelola aplikasi (mis. ganti paket).
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function updatePppoeSecretProfile(Router $router, string $username, string $profile, string $managedCommentPrefix): array;

    /**
     * Nonaktifkan atau aktifkan PPPoE secret yang dikelola aplikasi (tidak pernah menghapus secret).
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function setPppoeSecretDisabled(Router $router, string $username, bool $disabled, string $managedCommentPrefix): array;

    /**
     * Ekspor konfigurasi router (.rsc tanpa data sensitif).
     *
     * @return array{success: bool, simulated: bool, message: string, content: ?string, filename: ?string}
     */
    public function exportConfig(Router $router): array;

    /**
     * Buat user hotspot (voucher) di router MikroTik dengan penanda komentar kepemilikan.
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function createHotspotUser(Router $router, string $username, string $password, string $profile, string $uptimeLimit, string $comment): array;

    /**
     * Nonaktifkan user hotspot yang dikelola aplikasi (tidak pernah menghapus).
     *
     * @return array{success: bool, simulated: bool, message: string}
     */
    public function disableHotspotUser(Router $router, string $username, string $managedCommentPrefix): array;

    /**
     * Baca sensor kesehatan router (suhu CPU, voltase) dari /system/health/print.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array{name: string, value: string, type: string}>}
     */
    public function getSystemHealth(Router $router): array;

    /**
     * Baca daftar Simple Queue (pemakaian bandwidth per pelanggan).
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getSimpleQueues(Router $router): array;

    /**
     * Baca daftar sesi aktif Hotspot.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getHotspotActive(Router $router): array;

    /**
     * Baca daftar DHCP Lease.
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getDhcpLeases(Router $router): array;

    /**
     * Baca daftar Netwatch (status AP / ODP).
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array<string, mixed>>}
     */
    public function getNetwatch(Router $router): array;

    /**
     * Baca log router terbaru (terbatas agar tidak membebani CPU RB5009).
     *
     * @return array{success: bool, simulated: bool, message: string, data: list<array{time: string, topics: string, message: string}>}
     */
    public function getRouterLogs(Router $router, int $limit = 100): array;

    /**
     * Jalankan ping read-only dari router ke target IP/hostname tervalidasi (maks. 5 paket).
     *
     * @return array{success: bool, simulated: bool, message: string, data: array<string, mixed>}
     */
    public function pingFromRouter(Router $router, string $target, int $count = 4): array;
}
