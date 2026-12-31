<?php

namespace App\Enums;

enum BalanceTransactionType: string
{
    case Overpayment = 'overpayment';
    case InvoiceDeduction = 'invoice_deduction';
    case VoidReversal = 'void_reversal';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Overpayment => 'Kelebihan Bayar',
            self::InvoiceDeduction => 'Potong Tagihan',
            self::VoidReversal => 'Pembatalan Pembayaran',
            self::Adjustment => 'Penyesuaian',
        };
    }
}
