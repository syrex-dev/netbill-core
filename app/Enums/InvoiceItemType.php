<?php

namespace App\Enums;

enum InvoiceItemType: string
{
    case Package = 'package';
    case Prorata = 'prorata';
    case Installation = 'installation';
    case Discount = 'discount';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Package => 'Biaya Paket',
            self::Prorata => 'Prorata',
            self::Installation => 'Biaya Pasang',
            self::Discount => 'Diskon',
            self::Other => 'Biaya Lain',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Package->value => self::Package->label(),
            self::Prorata->value => self::Prorata->label(),
            self::Installation->value => self::Installation->label(),
            self::Discount->value => self::Discount->label(),
            self::Other->value => self::Other->label(),
        ];
    }
}
