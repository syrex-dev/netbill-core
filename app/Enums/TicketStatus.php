<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Baru',
            self::InProgress => 'Dikerjakan',
            self::Resolved => 'Selesai',
            self::Closed => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::InProgress => 'warning',
            self::Resolved => 'success',
            self::Closed => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Open->value => self::Open->label(),
            self::InProgress->value => self::InProgress->label(),
            self::Resolved->value => self::Resolved->label(),
            self::Closed->value => self::Closed->label(),
        ];
    }
}
