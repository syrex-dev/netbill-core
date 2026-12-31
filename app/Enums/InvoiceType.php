<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Monthly = 'monthly';
    case Installation = 'installation';
    case Manual = 'manual';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Bulanan',
            self::Installation => 'Pasang Baru',
            self::Manual => 'Manual',
            self::Other => 'Lainnya',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Monthly->value => self::Monthly->label(),
            self::Installation->value => self::Installation->label(),
            self::Manual->value => self::Manual->label(),
            self::Other->value => self::Other->label(),
        ];
    }
}
