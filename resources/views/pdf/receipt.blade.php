<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 0; padding: 24px 28px; }
        .header { border-bottom: 1.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: middle; width: 55%; }
        .header-right { display: table-cell; text-align: right; vertical-align: middle; width: 45%; }
        .mark {
            display: inline-block;
            width: 24px;
            height: 24px;
            line-height: 24px;
            text-align: center;
            background: #0f172a;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            border-radius: 4px;
            margin-right: 6px;
            vertical-align: middle;
        }
        .brand { display: inline-block; font-size: 16px; font-weight: bold; color: #0f172a; vertical-align: middle; margin: 0; }
        .sub { font-size: 9.5px; color: #64748b; margin-top: 3px; }
        .title { font-size: 12px; font-weight: bold; letter-spacing: 1px; color: #64748b; margin: 0; }
        .receipt-no { font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .status-pill {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 8px;
            font-size: 9px;
            font-weight: bold;
            border-radius: 999px;
            letter-spacing: 0.5px;
        }
        .status-ok { background: #dcfce7; color: #166534; }
        .status-void { background: #fee2e2; color: #991b1b; }
        .void-banner { background: #fef2f2; border: 1px solid #dc2626; color: #991b1b; padding: 8px 12px; font-weight: bold; text-align: center; margin-bottom: 14px; font-size: 10.5px; border-radius: 4px; }
        .info-grid { display: table; width: 100%; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
        .info-col { display: table-cell; width: 50%; vertical-align: top; }
        .info-row { margin-bottom: 4px; font-size: 10.5px; }
        .label { color: #64748b; display: inline-block; width: 92px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.items th {
            background: #f8fafc;
            text-align: left;
            padding: 8px 10px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
        }
        table.items td { padding: 9px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10.5px; }
        .text-right { text-align: right; }
        .total-row td {
            font-weight: bold;
            background: #f8fafc;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            font-size: 12px;
            padding: 10px;
        }
        .notes { font-size: 10px; color: #475569; margin-top: 12px; padding: 8px 10px; background: #f8fafc; border-left: 2px solid #cbd5e1; }
        .footer { margin-top: 26px; display: table; width: 100%; font-size: 10px; }
        .footer-left { display: table-cell; width: 65%; vertical-align: bottom; color: #64748b; line-height: 1.5; }
        .footer-right { display: table-cell; width: 35%; text-align: center; vertical-align: bottom; }
        .sign-space { height: 46px; }
        .sign-line { border-top: 1px solid #94a3b8; width: 130px; margin: 0 auto 4px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <span class="mark">TC</span>
            <span class="brand">{{ $businessName }}</span>
            <div class="sub">Layanan Internet RT/RW Net</div>
        </div>
        <div class="header-right">
            <p class="title">KWITANSI PEMBAYARAN</p>
            <div class="receipt-no">{{ $payment->receipt_number }}</div>
            @if ($payment->isVoided())
                <span class="status-pill status-void">DIBATALKAN</span>
            @else
                <span class="status-pill status-ok">SAH / DITERIMA</span>
            @endif
        </div>
    </div>

    @if ($payment->isVoided())
        <div class="void-banner">
            DIBATALKAN (VOID) - {{ $payment->voided_at?->format('d/m/Y H:i') }} WIB · Alasan: {{ $payment->void_reason }}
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
                <th class="text-right" style="width: 135px;">Nominal</th>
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
                    <td colspan="2">Pembayaran dicatat sebagai kelebihan bayar</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($payment->amount) }}</td>
                </tr>
            @endforelse

            @if ($payment->allocations->isNotEmpty() && $payment->unallocated_amount > 0)
                <tr>
                    <td colspan="2">Kelebihan bayar (memotong tagihan berikutnya)</td>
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
        <div class="notes"><strong>Catatan:</strong> {{ $payment->notes }}</div>
    @endif

    <div class="footer">
        <div class="footer-left">
            Simpan kwitansi ini sebagai bukti pembayaran yang sah.<br>
            Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB.
        </div>
        <div class="footer-right">
            Penerima,
            <div class="sign-space"></div>
            <div class="sign-line"></div>
            <strong>{{ $payment->receiver?->name ?? 'Admin' }}</strong>
        </div>
    </div>
</body>
</html>
