<?php

namespace App\Services\MikroTik;

use App\Models\Router;

class RouterOsV7Guide
{
    /**
     * Hasilkan skrip terminal Winbox khusus RB5009UG+S+ (arm64) RouterOS v7.20.7 (long-term)
     * dimulai dengan hak BACA SAJA (read,api) dan dibatasi IP WireGuard server.
     */
    public static function buildScript(?Router $router = null, string $vpsTunnelIp = '10.77.0.2/32'): string
    {
        $apiUser = $router?->username ?: 'tantricell-api';
        $apiPort = (int) ($router?->port ?: 8729);
        $prefix = $router?->managed_comment_prefix ?: 'TantriCell';

        return <<<MIKROTIK
# ==============================================================================
# Skrip Setup RouterOS v7.20.7 (long-term) — RB5009UG+S+ (arm64)
# Tujuan: User API khusus BACA SAJA (Fase 9) melalui API-SSL + WireGuard
# JANGAN jalankan sebelum membaca komentar tiap baris!
# ==============================================================================

# 1. WAJIB: Backup biner & export konfigurasi dulu sebelum mengubah apa pun
/system/backup/save name=sebelum-tantricell
/export show-sensitive=no file=sebelum-tantricell

# 2. Buat sertifikat self-signed untuk API-SSL (jika belum ada sertifikat CA)
/certificate/add name=tantricell-ca common-name=tantricell-ca key-usage=key-cert-sign,crl-sign days-valid=3650
/certificate/sign tantricell-ca
/certificate/add name=tantricell-api-ssl common-name=rb5009-tantricell key-usage=digital-signature,key-encipherment,tls-server days-valid=1825
/certificate/sign tantricell-api-ssl ca=tantricell-ca

# 3. Buat grup user API khusus BACA SAJA (minimal, bukan admin/full/sensitive)
#    Catatan: Password secret PPPoE tidak pernah dibaca/diminta oleh aplikasi.
/user/group/add name=tantricell-ro policy=read,api comment="Hanya baca untuk TantriCell"

# 3b. OPSIONAL — hanya jika ingin mengaktifkan fitur Ping dari router:
#     Dampak policy 'test': mengizinkan alat diagnostik RouterOS (ping, traceroute,
#     bandwidth-test, fetch). TIDAK mengizinkan ubah konfigurasi atau baca password.
#     Aplikasi TantriCell sendiri HANYA memanggil perintah /ping (maks. 5 paket,
#     target IP/hostname tervalidasi ketat).
# /user/group/set tantricell-ro policy=read,api,test

# 4. Buat user API dibatasi HANYA dari IP tunnel WireGuard VPS ({$vpsTunnelIp})
# Ganti GANTI_DENGAN_PASSWORD_KUAT dengan password acak minimal 16 karakter
/user/add name={$apiUser} group=tantricell-ro address={$vpsTunnelIp} password="GANTI_DENGAN_PASSWORD_KUAT" comment="Akun API {$prefix}"

# 5. Aktifkan API-SSL (port {$apiPort}) dibatasi IP VPS, dan nonaktifkan API plaintext (8728)
/ip/service/set api-ssl disabled=no port={$apiPort} certificate=tantricell-api-ssl address={$vpsTunnelIp}
/ip/service/set api disabled=yes

# 6. Contoh firewall agar API-SSL, Winbox (8291), dan SSH (22) TIDAK terbuka ke internet
# Sesuaikan interface WAN Anda (mis. ether1 atau pppoe-out1)
/ip/firewall/filter/add chain=input in-interface-list=WAN dst-port=8728,8729,8291,22 protocol=tcp action=drop place-before=0 comment="Blokir akses manajemen dari WAN"

# 7. Template WireGuard (ganti PUBLIC_KEY_VPS & IP_PUBLIK_VPS sesuai server VPS Anda)
# /interface/wireguard/add name=wg-tantricell listen-port=13231 comment="Tunnel ke VPS TantriCell"
# /ip/address/add address=10.77.0.1/30 interface=wg-tantricell
# /interface/wireguard/peers/add interface=wg-tantricell public-key="PUBLIC_KEY_VPS" allowed-address={$vpsTunnelIp} endpoint-address=IP_PUBLIK_VPS endpoint-port=51820 persistent-keepalive=25s
# /ip/firewall/filter/add chain=input protocol=udp dst-port=13231 action=accept comment="Izinkan WireGuard TantriCell"

# ------------------------------------------------------------------------------
# CATATAN FASE 10 (JANGAN DIJALANKAN SEKARANG — tunggu persetujuan perintah tulis):
# /user/group/set tantricell-ro policy=read,write,api
# ------------------------------------------------------------------------------
MIKROTIK;
    }
}
