<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tagihan {{ $invoice->number }} - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; padding: 16px; }
        .card { max-width: 680px; margin: 0 auto; background: #fff; border-radius: 14px; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08); overflow: hidden; }
        .top { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; padding: 20px 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
        .brand { font-size: 20px; font-weight: 700; margin: 0; }
        .inv-no { font-size: 13px; opacity: 0.9; margin-top: 2px; }
        .badge { padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-unpaid { background: #fee2e2; color: #991b1b; }
        .badge-partial { background: #fef3c7; color: #92400e; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-cancelled { background: #e2e8f0; color: #334155; }
        .body { padding: 20px 24px; }
        .overdue { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 16px; font-weight: 600; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 20px; font-size: 14px; }
        .meta-label { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
        .meta-value { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; font-size: 12px; color: #64748b; border-bottom: 1px solid #e2e8f0; padding: 8px 4px; }
        td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; }
        .right { text-align: right; }
        .summary { margin-top: 16px; border-top: 2px solid #e2e8f0; padding-top: 12px; }
        .summary-row { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 6px; }
        .summary-total { font-size: 18px; font-weight: 700; color: #0284c7; margin-top: 8px; }
        .payments { margin-top: 22px; background: #f8fafc; border-radius: 10px; padding: 14px; }
        .payments h3 { margin: 0 0 10px; font-size: 13px; color: #334155; }
        .foot { text-align: center; font-size: 12px; color: #64748b; padding: 14px 24px 20px; border-top: 1px solid #f1f5f9; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            .card { background: #1e293b; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4); }
            th, td { border-color: #334155; }
            th, .meta-label, .foot { color: #94a3b8; }
            .payments { background: #0f172a !important; border-color: #334155 !important; }
            .payments h3 { color: #bae6fd; }
            .summary { border-top-color: #334155; }
            .foot { border-top-color: #334155; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="top">
            <div>
                <h1 class="brand">{{ $businessName }}</h1>
                <div class="inv-no">Tagihan No. {{ $invoice->number }}</div>
            </div>
            <span class="badge badge-{{ $invoice->status->value }}">
                {{ $invoice->is_overdue ? 'Menunggak' : $invoice->status->label() }}
            </span>
        </div>

        <div class="body">
            @if ($invoice->is_overdue)
                <div class="overdue">
                    Tagihan ini sudah melewati tanggal jatuh tempo ({{ $invoice->due_date?->translatedFormat('d F Y') }}). Mohon segera lakukan pembayaran agar layanan tetap aktif.
                </div>
            @endif

            <div class="grid">
                <div>
                    <div class="meta-label">Pelanggan</div>
                    <div class="meta-value">{{ $invoice->customer?->name }}</div>
                    <div style="font-size: 13px; color: #475569;">{{ $invoice->customer?->code }} · {{ $maskedPhone }}</div>
                </div>
                <div>
                    <div class="meta-label">Paket &amp; Periode</div>
                    <div class="meta-value">{{ $invoice->customer?->package?->name ?? '-' }}</div>
                    <div style="font-size: 13px; color: #475569;">Periode: {{ $invoice->period ?? '-' }}</div>
                </div>
                <div>
                    <div class="meta-label">Jatuh Tempo</div>
                    <div class="meta-value">{{ $invoice->due_date?->translatedFormat('d F Y') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Rincian</th>
                        <th class="right">Qty</th>
                        <th class="right">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="right">{{ $item->qty }}</td>
                            <td class="right">{{ \App\Support\Money::formatRupiah($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>{{ \App\Support\Money::formatRupiah($invoice->subtotal) }}</span>
                </div>
                @if ($invoice->discount_amount > 0)
                    <div class="summary-row">
                        <span>Diskon</span>
                        <span>- {{ \App\Support\Money::formatRupiah($invoice->discount_amount) }}</span>
                    </div>
                @endif
                <div class="summary-row">
                    <span>Total Tagihan</span>
                    <strong>{{ \App\Support\Money::formatRupiah($invoice->total) }}</strong>
                </div>
                <div class="summary-row">
                    <span>Sudah Dibayar</span>
                    <span>{{ \App\Support\Money::formatRupiah($invoice->paid_amount) }}</span>
                </div>
                <div class="summary-row summary-total">
                    <span>Sisa Tagihan</span>
                    <span>{{ \App\Support\Money::formatRupiah($invoice->remaining_amount) }}</span>
                </div>
            </div>

            @php
                $activeAllocations = $invoice->allocations->filter(fn ($a) => $a->payment && !$a->payment->isVoided());
            @endphp
            @if ($activeAllocations->isNotEmpty())
                <div class="payments">
                    <h3>Riwayat Pembayaran Tercatat</h3>
                    <table>
                        <tbody>
                            @foreach ($activeAllocations as $alloc)
                                <tr>
                                    <td>{{ $alloc->payment->receipt_number }}</td>
                                    <td>{{ $alloc->payment->paid_at?->format('d/m/Y H:i') }} ({{ $alloc->payment->method?->label() }})</td>
                                    <td class="right"><strong>{{ \App\Support\Money::formatRupiah($alloc->amount) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($invoice->notes)
                <p style="font-size: 13px; color: #475569; margin-top: 16px;"><strong>Catatan:</strong> {{ $invoice->notes }}</p>
            @endif

            @if ($invoice->remaining_amount > 0 && ($doorToDoorNote !== '' || $bankAccounts !== ''))
                <div class="payments" style="margin-top: 16px; border: 1px solid #bae6fd; background: #f0f9ff;">
                    <h3 style="color: #0369a1;">Cara Pembayaran</h3>
                    @if ($doorToDoorNote !== '')
                        <p style="font-size: 13px; margin: 0 0 8px; color: #0f172a;">{{ $doorToDoorNote }}</p>
                    @endif
                    @if ($bankAccounts !== '')
                        <div style="font-size: 13px; white-space: pre-line; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px;">{{ $bankAccounts }}</div>
                    @endif
                    <div style="margin-top: 10px;">
                        <a href="{{ route('portal.login') }}" style="display: inline-block; background: #0284c7; color: #fff; text-decoration: none; font-size: 13px; font-weight: 600; padding: 8px 14px; border-radius: 8px;">
                            Sudah Transfer? Konfirmasi di Portal Pelanggan
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <div class="foot">
            Halaman resmi informasi tagihan {{ $businessName }}. Tidak memerlukan login.
        </div>
    </div>
</body>
</html>
