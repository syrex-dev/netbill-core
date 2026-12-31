<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Normalisasi nomor WhatsApp Indonesia ke format 628xxxxxxxxx.
     */
    public static function normalize(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0062')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public static function isValidIndonesianMobile(?string $phone): bool
    {
        $normalized = self::normalize($phone);

        return (bool) preg_match('/^628\d{7,13}$/', $normalized);
    }
}
