<?php

namespace App\Enums;

enum MessageType: string
{
    case InvoiceCreated = 'invoice_created';
    case ReminderHMinus3 = 'reminder_h_minus_3';
    case ReminderDue = 'reminder_due';
    case ReminderHPlus3 = 'reminder_h_plus_3';
    case PaymentReceived = 'payment_received';
    case Isolated = 'isolated';
    case Broadcast = 'broadcast';

    public function label(): string
    {
        return match ($this) {
            self::InvoiceCreated => 'Tagihan Baru',
            self::ReminderHMinus3 => 'Pengingat H-3',
            self::ReminderDue => 'Pengingat Hari H',
            self::ReminderHPlus3 => 'Pengingat H+3',
            self::PaymentReceived => 'Pembayaran Diterima',
            self::Isolated => 'Pemberitahuan Isolir',
            self::Broadcast => 'Pengumuman',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::InvoiceCreated->value => self::InvoiceCreated->label(),
            self::ReminderHMinus3->value => self::ReminderHMinus3->label(),
            self::ReminderDue->value => self::ReminderDue->label(),
            self::ReminderHPlus3->value => self::ReminderHPlus3->label(),
            self::PaymentReceived->value => self::PaymentReceived->label(),
            self::Isolated->value => self::Isolated->label(),
            self::Broadcast->value => self::Broadcast->label(),
        ];
    }

    public function isInvoiceReminder(): bool
    {
        return in_array($this, [
            self::InvoiceCreated,
            self::ReminderHMinus3,
            self::ReminderDue,
            self::ReminderHPlus3,
        ], true);
    }
}
