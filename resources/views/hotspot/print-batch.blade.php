<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Voucher {{ $batch->code }} - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; padding: 14px; background: #fff; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #cbd5e1; }
        .toolbar h1 { font-size: 16px; margin: 0; }
        .btn-print { background: #0284c7; color: #fff; border: none; border-radius: 8px; padding: 8px 16px; font-weight: 600; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        .card { border: 1.5px dashed #64748b; border-radius: 8px; padding: 10px; break-inside: avoid; page-break-inside: avoid; }
        .card-head { display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; color: #0369a1; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 6px; }
        .code { text-align: center; font-family: "Courier New", monospace; font-size: 17px; font-weight: 800; letter-spacing: 1px; background: #f1f5f9; border-radius: 6px; padding: 6px 4px; margin: 4px 0; }
        .cred { font-size: 10px; text-align: center; color: #334155; }
        .meta { display: flex; justify-content: space-between; font-size: 10px; color: #475569; margin-top: 6px; }
        .price { font-size: 12px; font-weight: 800; color: #0f172a; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            .grid { grid-template-columns: repeat(4, 1fr); gap: 6px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <h1>Cetak Batch Voucher: {{ $batch->code }} ({{ $batch->vouchers->count() }} lembar)</h1>
            <div style="font-size: 12px; color: #64748b;">
                Paket: {{ $batch->package?->name }} · Reseller: {{ $batch->reseller?->name ?? 'Penjualan Langsung' }}
            </div>
        </div>
        <button class="btn-print" onclick="window.print()">Cetak Sekarang</button>
    </div>

    <div class="grid">
        @foreach ($batch->vouchers as $voucher)
            <div class="card">
                <div class="card-head">
                    <span>{{ $businessName }}</span>
                    <span>{{ $batch->package?->speed_label ?: 'WiFi Hotspot' }}</span>
                </div>
                <div class="code">{{ $voucher->username }}</div>
                @if ($voucher->password !== $voucher->username)
                    <div class="cred">Pass: <strong>{{ $voucher->password }}</strong></div>
                @else
                    <div class="cred">Kode = Username &amp; Password</div>
                @endif
                <div class="meta">
                    <span>{{ $batch->package?->duration_label }}</span>
                    <span class="price">{{ \App\Support\Money::formatRupiah($voucher->price) }}</span>
                </div>
                @if ($voucher->expires_at)
                    <div style="font-size: 9px; color: #64748b; text-align: center; margin-top: 4px;">
                        Berlaku s/d {{ $voucher->expires_at->format('d/m/Y') }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</body>
</html>
