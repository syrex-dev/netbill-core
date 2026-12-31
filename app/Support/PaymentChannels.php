<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class PaymentChannels
{
    /**
     * Ambil daftar kanal pembayaran manual (Bank & E-Wallet) terstruktur.
     * Jika belum diisi terstruktur, fallback mem-parsing teks billing.bank_accounts.
     *
     * @return array<int, array{type: string, provider: string, account_number: string, account_name: string}>
     */
    public static function all(): array
    {
        $raw = Setting::getValue('billing.payment_channels', []);
        $channels = [];

        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $provider = trim((string) ($item['provider'] ?? ''));
                $number = trim((string) ($item['account_number'] ?? ''));
                $name = trim((string) ($item['account_name'] ?? ''));
                $type = (($item['type'] ?? 'bank') === 'ewallet') ? 'ewallet' : 'bank';

                if ($provider === '' && $number === '') {
                    continue;
                }

                $channels[] = [
                    'type' => $type,
                    'provider' => $provider !== '' ? $provider : ($type === 'ewallet' ? 'E-Wallet' : 'Bank'),
                    'account_number' => $number,
                    'account_name' => $name,
                ];
            }
        }

        if ($channels !== []) {
            return $channels;
        }

        return static::parseLegacyBankAccounts((string) Setting::getValue('billing.bank_accounts', ''));
    }

    /**
     * Parsing fallback untuk format lama baris bebas, contoh:
     * "BCA 1234567890 a.n. TantriCell"
     *
     * @return array<int, array{type: string, provider: string, account_number: string, account_name: string}>
     */
    public static function parseLegacyBankAccounts(string $text): array
    {
        $ewalletKeywords = ['dana', 'ovo', 'gopay', 'go-pay', 'shopeepay', 'spay', 'linkaja', 'isaku'];
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $parsed = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $provider = $line;
            $number = '';
            $name = '';

            if (preg_match('/^([A-Za-z0-9\s\-]+?)\s+([0-9][0-9\s\-]{4,})\s*(?:a\.?n\.?\s*(.+))?$/i', $line, $m)) {
                $provider = trim($m[1]);
                $number = trim($m[2]);
                $name = trim((string) ($m[3] ?? ''));
            } elseif (preg_match('/^([A-Za-z0-9\-]+)\s*[:\-]\s*([0-9][0-9\s\-]{4,})\s*(?:a\.?n\.?\s*(.+))?$/i', $line, $m)) {
                $provider = trim($m[1]);
                $number = trim($m[2]);
                $name = trim((string) ($m[3] ?? ''));
            }

            $lowerProvider = mb_strtolower($provider);
            $type = 'bank';
            foreach ($ewalletKeywords as $kw) {
                if (str_contains($lowerProvider, $kw)) {
                    $type = 'ewallet';
                    break;
                }
            }

            $parsed[] = [
                'type' => $type,
                'provider' => $provider,
                'account_number' => $number,
                'account_name' => $name,
            ];
        }

        return $parsed;
    }

    /**
     * Format daftar kanal menjadi teks multi-baris agar kompatibel dengan
     * billing.bank_accounts (Portal Pelanggan, halaman tagihan publik, dan PDF Invoice).
     *
     * @param  array<int, array{type?: string, provider?: string, account_number?: string, account_name?: string}>  $channels
     */
    public static function toLinesText(array $channels): string
    {
        $lines = [];
        foreach ($channels as $ch) {
            $provider = trim((string) ($ch['provider'] ?? ''));
            $number = trim((string) ($ch['account_number'] ?? ''));
            $name = trim((string) ($ch['account_name'] ?? ''));
            if ($provider === '' && $number === '') {
                continue;
            }
            $line = trim($provider.' '.$number);
            if ($name !== '') {
                $line .= ' a.n. '.$name;
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /**
     * Informasi QRIS statis yang tersimpan di disk privat.
     *
     * @return array{path: ?string, has_image: bool, merchant_name: string, nmid: string}
     */
    public static function qrisInfo(): array
    {
        $path = trim((string) Setting::getValue('billing.qris_image_path', ''));
        $isValidPath = $path !== ''
            && str_starts_with($path, 'settings/qris/')
            && ! str_contains($path, '..');

        $hasImage = $isValidPath && Storage::disk('local')->exists($path);

        return [
            'path' => $hasImage ? $path : null,
            'has_image' => $hasImage,
            'merchant_name' => trim((string) Setting::getValue('billing.qris_merchant_name', '')),
            'nmid' => trim((string) Setting::getValue('billing.qris_nmid', '')),
        ];
    }

    /**
     * Susun pesan ringkas siap salin / kirim via WhatsApp untuk pelanggan.
     *
     * @param  array<int, array{type: string, provider: string, account_number: string, account_name: string}>  $channels
     * @param  array{path: ?string, has_image: bool, merchant_name: string, nmid: string}  $qris
     */
    public static function shareText(array $channels, array $qris, string $businessName): string
    {
        $lines = ["Info Pembayaran Resmi {$businessName}:"];

        $banks = array_filter($channels, fn (array $c): bool => ($c['type'] ?? 'bank') === 'bank');
        $ewallets = array_filter($channels, fn (array $c): bool => ($c['type'] ?? 'bank') === 'ewallet');

        if ($banks !== []) {
            $lines[] = '';
            $lines[] = 'Transfer Bank:';
            foreach ($banks as $c) {
                $row = '- '.trim($c['provider'].' '.$c['account_number']);
                if ($c['account_name'] !== '') {
                    $row .= ' a.n. '.$c['account_name'];
                }
                $lines[] = $row;
            }
        }

        if ($ewallets !== []) {
            $lines[] = '';
            $lines[] = 'E-Wallet:';
            foreach ($ewallets as $c) {
                $row = '- '.trim($c['provider'].' '.$c['account_number']);
                if ($c['account_name'] !== '') {
                    $row .= ' a.n. '.$c['account_name'];
                }
                $lines[] = $row;
            }
        }

        if ($qris['has_image']) {
            $lines[] = '';
            $merchant = $qris['merchant_name'] !== '' ? " ({$qris['merchant_name']})" : '';
            $lines[] = "QRIS statis tersedia{$merchant}.";
        }

        $lines[] = '';
        $lines[] = 'Mohon kirim bukti transfer/QRIS setelah membayar. Terima kasih.';

        return implode("\n", $lines);
    }
}
