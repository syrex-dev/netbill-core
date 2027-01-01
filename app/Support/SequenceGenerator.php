<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SequenceGenerator
{
    /**
     * Ambil angka urut berikutnya secara aman dari race condition menggunakan penguncian baris.
     */
    public static function next(string $key): int
    {
        return DB::transaction(function () use ($key): int {
            $now = now();

            DB::table('sequences')->insertOrIgnore([
                'key' => $key,
                'last_value' => 0,
                'updated_at' => $now,
            ]);

            $row = DB::table('sequences')
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            $nextValue = ((int) ($row->last_value ?? 0)) + 1;

            DB::table('sequences')
                ->where('key', $key)
                ->update([
                    'last_value' => $nextValue,
                    'updated_at' => $now,
                ]);

            return $nextValue;
        });
    }

    public static function nextCustomerCode(): string
    {
        return sprintf('PLG-%04d', self::next('customer'));
    }

    public static function nextInvoiceNumber(?string $period = null): string
    {
        $ym = ($period && preg_match('/^\d{4}-\d{2}$/', $period))
            ? str_replace('-', '', $period)
            : now()->format('Ym');

        $year = substr($ym, 0, 4);
        $month = substr($ym, 4, 2);

        return sprintf('INV/%s/%s/%04d', $year, $month, self::next("invoice:{$ym}"));
    }

    public static function nextReceiptNumber(?CarbonInterface $paidAt = null): string
    {
        $dt = $paidAt ?? now();
        $ym = $dt->format('Ym');

        return sprintf('KWT/%s/%s/%04d', $dt->format('Y'), $dt->format('m'), self::next("receipt:{$ym}"));
    }

    public static function nextTicketCode(): string
    {
        return sprintf('TKT-%04d', self::next('ticket'));
    }

    public static function nextVoucherBatchCode(): string
    {
        $ymd = now()->format('Ymd');

        return sprintf('VCH-%s-%04d', $ymd, self::next("voucher_batch:{$ymd}"));
    }

    public static function nextCollectorDepositCode(?CarbonInterface $depositedAt = null): string
    {
        $dt = $depositedAt ?? now();
        $ym = $dt->format('Ym');

        return sprintf('STR/%s/%s/%04d', $dt->format('Y'), $dt->format('m'), self::next("collector_deposit:{$ym}"));
    }
}
