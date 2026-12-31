<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Available = 'available';
    case Loaned = 'loaned';
    case Damaged = 'damaged';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Loaned => 'Dipinjamkan',
            self::Damaged => 'Rusak',
            self::Retired => 'Pensiun',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Loaned => 'info',
            self::Damaged => 'danger',
            self::Retired => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Available->value => self::Available->label(),
            self::Loaned->value => self::Loaned->label(),
            self::Damaged->value => self::Damaged->label(),
            self::Retired->value => self::Retired->label(),
        ];
    }
}
