<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 0; padding: 18px; }
        .header { border-bottom: 2px solid #0284c7; padding-bottom: 8px; margin-bottom: 12px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: top; }
        .header-right { display: table-cell; text-align: right; vertical-align: top; }
        .brand { font-size: 18px; font-weight: bold; color: #0284c7; margin: 0; }
        .sub { font-size: 10px; color: #6b7280; margin-top: 2px; }
        .title { font-size: 14px; font-weight: bold; letter-spacing: 1px; margin: 0; }
        .receipt-no { font-size: 11px; color: #374151; margin-top: 2px; }
        .void-banner { background: #fee2e2; border: 1px solid #dc2626; color: #991b1b; padding: 6px 10px; font-weight: bold; text-align: center; margin-bottom: 10px; font-size: 11px; }
        .info-grid { display: table; width: 100%; margin-bottom: 12px; }
        .info-col { display: table-cell; width: 50%; vertical-align: top; }
        .info-row { margin-bottom: 3px; }
        .label { color: #6b7280; display: inline-block; width: 95px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.items th { background: #f3f4f6; text-align: left; padding: 6px 8px; border: 1px solid #d1d5db; font-size: 10px; }
        table.items td { padding: 6px 8px; border: 1px solid #e5e7eb; font-size: 10px; }
        .text-right { text-align: right; }
        .total-row td { font-weight: bold; background: #f0f9ff; border-top: 2px solid #0284c7; font-size: 12px; }
        .footer { margin-top: 18px; display: table; width: 100%; font-size: 10px; }
        .footer-left { display: table-cell; width: 65%; vertical-align: bottom; color: #6b7280; }
        .footer-right { display: table-cell; width: 35%; text-align: center; vertical-align: bottom; }
        .sign-space { height: 42px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <p class="brand">{{ $businessName }}</p>
            <div class="sub">Layanan Internet RT RW Net</div>
        </div>
        <div class="header-right">
            <p class="title">KWITANSI PEMBAYARAN</p>
            <div class="receipt-no">No: <strong>{{ $payment->receipt_number }}</strong></div>
        </div>
    </div>

    @if ($payment->isVoided())
        <div class="void-banner">
            DIBATALKAN (VOID) — {{ $payment->voided_at?->format('d/m/Y H:i') }} — Alasan: {{ $payment->void_reason }}
        </div>
    @endif

    <div class="info-grid">
        <div class="info-col">
            <div class="info-row"><span class="label">Pelanggan</span>: <strong>{{ $payment->customer?->name }}</strong> ({{ $payment->customer?->code }})</div>
            <div class="info-row"><span class="label">Wilayah</span>: {{ $payment->customer?->area?->display_name ?? '-' }}</div>
            <div class="info-row"><span class="label">Paket</span>: {{ $payment->customer?->package?->name ?? '-' }}</div>
        </div>
        <div class="info-col">
            <div class="info-row"><span class="label">Tanggal Bayar</span>: {{ $payment->paid_at?->format('d/m/Y H:i') }} WIB</div>
            <div class="info-row"><span class="label">Metode</span>: {{ $payment->method?->label() }}</div>
            <div class="info-row"><span class="label">Diterima oleh</span>: {{ $payment->receiver?->name ?? '-' }}</div>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Keterangan / Alokasi Tagihan</th>
                <th style="width: 110px;">Periode</th>
                <th class="text-right" style="width: 130px;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payment->allocations as $allocation)
                <tr>
                    <td>Tagihan {{ $allocation->invoice?->number ?? '-' }}</td>
                    <td>{{ $allocation->invoice?->period ?? '-' }}</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($allocation->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2">Pembayaran disimpan sebagai saldo pelanggan</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($payment->amount) }}</td>
                </tr>
            @endforelse

            @if ($payment->allocations->isNotEmpty() && $payment->unallocated_amount > 0)
                <tr>
                    <td colspan="2">Kelebihan bayar (masuk saldo pelanggan)</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($payment->unallocated_amount) }}</td>
                </tr>
            @endif

            <tr class="total-row">
                <td colspan="2" class="text-right">TOTAL DITERIMA</td>
                <td class="text-right">{{ \App\Support\Money::formatRupiah($payment->amount) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($payment->notes)
        <p style="font-size: 10px; color: #4b5563; margin-top: 8px;"><strong>Catatan:</strong> {{ $payment->notes }}</p>
    @endif

    <div class="footer">
        <div class="footer-left">
            Simpan kwitansi ini sebagai bukti pembayaran yang sah.<br>
            Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB.
        </div>
        <div class="footer-right">
            Penerima,
            <div class="sign-space"></div>
            <strong>{{ $payment->receiver?->name ?? 'Admin' }}</strong>
        </div>
    </div>
</body>
</html>
