<?php

namespace App\Enums;

enum CustomerStatus: string
{
    case Active = 'active';
    case Isolated = 'isolated';
    case Stopped = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Isolated => 'Isolir',
            self::Stopped => 'Berhenti',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Isolated => 'warning',
            self::Stopped => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Active->value => self::Active->label(),
            self::Isolated->value => self::Isolated->label(),
            self::Stopped->value => self::Stopped->label(),
        ];
    }
}
