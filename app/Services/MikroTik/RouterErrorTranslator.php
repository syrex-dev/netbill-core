<?php

namespace App\Services\MikroTik;

use RouterOS\Exceptions\BadCredentialsException;
use RouterOS\Exceptions\ConnectException;
use Throwable;

class RouterErrorTranslator
{
    public static function translate(Throwable $e): string
    {
        $raw = trim($e->getMessage());
        $lower = mb_strtolower($raw);

        if ($e instanceof BadCredentialsException || str_contains($lower, 'invalid user name or password') || str_contains($lower, 'cannot log in')) {
            return "Username atau password API ditolak oleh MikroTik. Pastikan user API ada dan password benar. ({$raw})";
        }

        if (str_contains($lower, 'not enough permissions')) {
            return "User API tidak memiliki izin cukup untuk perintah ini (saat ini mode baca saja hanya membutuhkan policy read,api). ({$raw})";
        }

        if (str_contains($lower, 'ssl') || str_contains($lower, 'certificate') || str_contains($lower, 'crypto') || str_contains($lower, 'handshake')) {
            return "Gagal membuat koneksi API-SSL (TLS). Pastikan sertifikat terpasang di /ip service api-ssl, port 8729 sesuai, atau nonaktifkan verifikasi ketat jika memakai sertifikat self-signed di dalam WireGuard. ({$raw})";
        }

        if (str_contains($lower, 'connection refused')) {
            return "Koneksi ditolak oleh router. Pastikan layanan api-ssl (8729) aktif di /ip service dan firewall/address mengizinkan IP server ini. ({$raw})";
        }

        if (str_contains($lower, 'timed out') || str_contains($lower, 'timeout')) {
            return "Waktu koneksi habis (timeout). Periksa apakah tunnel WireGuard aktif, IP router benar, dan firewall tidak memblokir akses. ({$raw})";
        }

        if (str_contains($lower, 'network is unreachable') || str_contains($lower, 'no route to host')) {
            return "Alamat router tidak terjangkau dari jaringan server. Periksa rute VPN WireGuard menuju router. ({$raw})";
        }

        if ($e instanceof ConnectException) {
            return "Tidak dapat terhubung ke RouterOS API: {$raw}";
        }

        return $raw !== '' ? $raw : 'Terjadi kesalahan tidak dikenal saat menghubungi router MikroTik.';
    }
}
