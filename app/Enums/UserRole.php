<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Collector = 'kolektor';
    case Technician = 'teknisi';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Collector => 'Kolektor',
            self::Technician => 'Teknisi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Owner => 'danger',
            self::Admin => 'info',
            self::Collector => 'warning',
            self::Technician => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Owner->value => self::Owner->label(),
            self::Admin->value => self::Admin->label(),
            self::Collector->value => self::Collector->label(),
            self::Technician->value => self::Technician->label(),
        ];
    }
}
