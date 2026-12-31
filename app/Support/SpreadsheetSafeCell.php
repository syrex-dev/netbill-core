<?php

namespace App\Support;

final class SpreadsheetSafeCell
{
    /**
     * Cegah formula injection (CSV/Excel Injection) pada cell string ekspor.
     * Nilai numerik (int/float) dibiarkan asli agar tetap bisa dijumlahkan di Excel.
     */
    public static function sanitize(mixed $value): string|int|float|bool|null
    {
        if (! is_string($value)) {
            return $value;
        }

        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  list<mixed>  $row
     * @return list<string|int|float|bool|null>
     */
    public static function sanitizeRow(array $row): array
    {
        return array_map(self::sanitize(...), $row);
    }
}
