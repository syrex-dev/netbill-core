<?php

namespace App\Services\Portal;

use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\CustomerPortalOtp;
use App\Models\Setting;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CustomerPortalAuthService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_DAILY_REQUESTS = 5;

    public function __construct(
        private readonly WhatsAppGateway $whatsapp,
    ) {}

    /**
     * Simulasi OTP hanya aktif pada environment lokal/testing dengan driver WAHA palsu (fake).
     * Tidak pernah aktif di produksi atau saat mengirim WhatsApp asli.
     */
    public function isDevSimulation(): bool
    {
        return app()->environment('local', 'testing')
            && strtolower((string) config('services.waha.driver', 'waha')) === 'fake';
    }

    /**
     * Minta kode OTP login portal melalui WhatsApp.
     * Pesan dikembalikan secara umum agar nomor pelanggan tidak mudah dienumerasi.
     *
     * @return array{sent: bool, message: string, cooldown?: bool, dev_otp?: string}
     */
    public function requestOtp(string $rawPhone): array
    {
        $phone = PhoneNormalizer::normalize($rawPhone);
        if ($phone === '' || ! preg_match('/^62\d{8,15}$/', $phone)) {
            return [
                'sent' => false,
                'message' => 'Format nomor WhatsApp tidak valid. Gunakan format 08... atau 628....',
            ];
        }

        $genericMessage = 'Jika nomor WhatsApp terdaftar, kode OTP 6 digit telah dikirim. Berlaku 5 menit.';

        // Terapkan cooldown di cache untuk SEMUA nomor (terdaftar maupun tidak) agar tidak bisa ditebak
        $cooldownKey = "portal_otp_cd:{$phone}";
        if (Cache::has($cooldownKey)) {
            return ['sent' => true, 'message' => $genericMessage];
        }
        Cache::put($cooldownKey, true, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

        $customer = Customer::query()
            ->where('phone', $phone)
            ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
            ->orderBy('id')
            ->first();

        if (! $customer) {
            return ['sent' => true, 'message' => $genericMessage];
        }

        // Batasi permintaan OTP harian per nomor (maks 5 kali/hari) tanpa membocorkan status nomor
        $dailyCount = CustomerPortalOtp::query()
            ->where('phone', $phone)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        if ($dailyCount >= self::MAX_DAILY_REQUESTS) {
            return ['sent' => true, 'message' => $genericMessage];
        }

        $recent = CustomerPortalOtp::query()
            ->where('phone', $phone)
            ->where('created_at', '>=', now()->subSeconds(self::RESEND_COOLDOWN_SECONDS))
            ->exists();

        if ($recent) {
            return ['sent' => true, 'message' => $genericMessage];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        CustomerPortalOtp::query()->create([
            'customer_id' => $customer->id,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'created_at' => now(),
        ]);

        $businessName = (string) Setting::getValue('business.name', 'TantriCell');
        $body = "Kode OTP Portal Pelanggan *{$businessName}*: *{$code}*\n\nBerlaku 5 menit. Jangan berikan kode ini kepada siapa pun.";

        try {
            $this->whatsapp->sendText($phone, $body);
        } catch (Throwable) {
            // Jangan bocorkan kegagalan internal atau status nomor
        }

        $result = ['sent' => true, 'message' => $genericMessage];
        if ($this->isDevSimulation()) {
            $result['dev_otp'] = $code;
        }

        return $result;
    }

    /**
     * Verifikasi kode OTP login portal.
     */
    public function verifyOtp(string $rawPhone, string $code): ?Customer
    {
        $phone = PhoneNormalizer::normalize($rawPhone);
        $code = preg_replace('/\D+/', '', $code) ?? '';
        if ($phone === '' || strlen($code) !== 6) {
            return null;
        }

        /** @var CustomerPortalOtp|null $otp */
        $otp = CustomerPortalOtp::query()
            ->with('customer')
            ->where('phone', $phone)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            return null;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return null;
        }

        $otp->update(['used_at' => now()]);

        return $otp->customer;
    }
}
