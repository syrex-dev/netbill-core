<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antre',
            self::Sent => 'Terkirim',
            self::Delivered => 'Sampai',
            self::Read => 'Dibaca',
            self::Failed => 'Gagal',
            self::Cancelled => 'Batal',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued => 'gray',
            self::Sent => 'info',
            self::Delivered => 'primary',
            self::Read => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'warning',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Queued->value => self::Queued->label(),
            self::Sent->value => self::Sent->label(),
            self::Delivered->value => self::Delivered->label(),
            self::Read->value => self::Read->label(),
            self::Failed->value => self::Failed->label(),
            self::Cancelled->value => self::Cancelled->label(),
        ];
    }
}
