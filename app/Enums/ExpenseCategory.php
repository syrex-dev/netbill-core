<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Bandwidth = 'bandwidth';
    case Electricity = 'electricity';
    case Maintenance = 'maintenance';
    case Equipment = 'equipment';
    case Salary = 'salary';
    case Transport = 'transport';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Bandwidth => 'Bandwidth / ISP Induk',
            self::Electricity => 'Listrik & Utilitas',
            self::Maintenance => 'Perawatan Jaringan',
            self::Equipment => 'Perangkat & Kabel',
            self::Salary => 'Gaji / Fee Teknisi & Kolektor',
            self::Transport => 'Transportasi & BBM',
            self::Other => 'Lain-lain',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Bandwidth->value => self::Bandwidth->label(),
            self::Electricity->value => self::Electricity->label(),
            self::Maintenance->value => self::Maintenance->label(),
            self::Equipment->value => self::Equipment->label(),
            self::Salary->value => self::Salary->label(),
            self::Transport->value => self::Transport->label(),
            self::Other->value => self::Other->label(),
        ];
    }
}
