@php
    $activeAllocations = $invoice->allocations->filter(fn ($a) => $a->payment && ! $a->payment->isVoided());
    $statusLabel = $invoice->is_overdue ? 'MENUNGGAK' : strtoupper($invoice->status->label());
    $statusColor = $invoice->is_overdue ? '#991b1b' : match ($invoice->status->value) {
        'paid' => '#166534',
        'partial' => '#92400e',
        'cancelled' => '#475569',
        default => '#991b1b',
    };
    $statusBorder = $invoice->is_overdue ? '#dc2626' : match ($invoice->status->value) {
        'paid' => '#16a34a',
        'partial' => '#d97706',
        'cancelled' => '#64748b',
        default => '#dc2626',
    };
    $businessPhone = (string) \App\Models\Setting::getValue('business.phone', '');
    $businessAddress = (string) \App\Models\Setting::getValue('business.address', '');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 18mm 18mm 18mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111827;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }

        /* Kop Surat Resmi */
        .letterhead {
            display: table;
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .lh-left {
            display: table-cell;
            vertical-align: top;
            width: 60%;
        }
        .lh-right {
            display: table-cell;
            vertical-align: top;
            text-align: right;
            width: 40%;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.3px;
            margin: 0;
        }
        .company-tagline {
            font-size: 9px;
            color: #475569;
            margin-top: 2px;
        }
        .company-contact {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 3px;
        }
        .doc-title {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #0f172a;
            margin: 0;
        }
        .doc-number {
            font-size: 10px;
            color: #334155;
            margin-top: 3px;
        }

        /* Stempel Status Formal */
        .stamp {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 10px;
            border: 1.5px solid {{ $statusBorder }};
            color: {{ $statusColor }};
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* Blok Info Pelanggan & Tagihan */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-table td {
            vertical-align: top;
            width: 50%;
            padding: 0;
        }
        .meta-box {
            padding-right: 14px;
        }
        .meta-box-right {
            padding-left: 14px;
            border-left: 1px solid #cbd5e1;
        }
        .section-kicker {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .meta-line {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-line td {
            padding: 1.5px 0;
            font-size: 9.5px;
            width: auto;
        }
        .meta-line td.key {
            width: 96px;
            color: #475569;
        }
        .cust-name {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }

        /* Tabel Rincian Formal */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .items-table thead th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 9px;
            border-top: 1px solid #0f172a;
            border-bottom: 1px solid #0f172a;
            text-align: left;
        }
        .items-table tbody td {
            padding: 8px 9px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 9.5px;
            vertical-align: top;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }

        /* Ringkasan Total */
        .summary-layout {
            display: table;
            width: 100%;
            margin-top: 12px;
        }
        .summary-left {
            display: table-cell;
            width: 52%;
            vertical-align: top;
            padding-right: 16px;
        }
        .summary-right {
            display: table-cell;
            width: 48%;
            vertical-align: top;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 3.5px 6px;
            font-size: 9.5px;
        }
        .summary-table tr.divider td {
            border-top: 1px solid #94a3b8;
            padding-top: 5px;
        }
        .summary-table tr.grand td {
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            background: #f1f5f9;
            font-size: 11px;
            font-weight: bold;
            padding: 6px;
        }

        /* Kotak Instruksi Pembayaran */
        .info-panel {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 9px 11px;
            margin-top: 4px;
            font-size: 8.8px;
        }
        .info-panel-title {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .bank-lines {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 8.5px;
            white-space: pre-line;
            margin-top: 4px;
            color: #0f172a;
        }

        /* Riwayat Pembayaran */
        .history-block {
            margin-top: 18px;
        }
        .history-title {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #334155;
            margin-bottom: 5px;
        }
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        .history-table th {
            background: #f8fafc;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
            padding: 5px 8px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            text-align: left;
        }
        .history-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 8.8px;
        }

        /* Tanda Tangan & Footer */
        .sign-area {
            display: table;
            width: 100%;
            margin-top: 28px;
        }
        .sign-left {
            display: table-cell;
            width: 60%;
            vertical-align: bottom;
            font-size: 8.5px;
            color: #64748b;
            line-height: 1.5;
        }
        .sign-right {
            display: table-cell;
            width: 40%;
            text-align: center;
            vertical-align: bottom;
            font-size: 9px;
        }
        .sign-space {
            height: 44px;
        }
        .sign-line {
            border-top: 1px solid #334155;
            width: 150px;
            margin: 0 auto 3px;
        }
        .doc-footer {
            margin-top: 20px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 8px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    {{-- Kop Surat Resmi --}}
    <div class="letterhead">
        <div class="lh-left">
            <p class="company-name">{{ strtoupper($businessName) }}</p>
            <div class="company-tagline">Layanan Internet RT/RW Net</div>
            @if ($businessAddress !== '' || $businessPhone !== '')
                <div class="company-contact">
                    {{ implode(' · ', array_filter([$businessAddress, $businessPhone !== '' ? "Telp/WA: {$businessPhone}" : null])) }}
                </div>
            @endif
        </div>
        <div class="lh-right">
            <p class="doc-title">INVOICE</p>
            <div class="doc-number">No. <strong>{{ $invoice->number }}</strong></div>
            <div class="stamp">{{ $statusLabel }}</div>
        </div>
    </div>

    {{-- Metadata Pelanggan & Tagihan --}}
    <table class="meta-table">
        <tr>
            <td>
                <div class="meta-box">
                    <div class="section-kicker">Ditagihkan Kepada</div>
                    <div class="cust-name">{{ $invoice->customer?->name ?? '-' }}</div>
                    <table class="meta-line">
                        <tr>
                            <td class="key">ID Pelanggan</td>
                            <td>: {{ $invoice->customer?->code ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="key">Telepon / WA</td>
                            <td>: {{ $maskedPhone }}</td>
                        </tr>
                        @if ($invoice->customer?->area?->display_name)
                            <tr>
                                <td class="key">Wilayah</td>
                                <td>: {{ $invoice->customer->area->display_name }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="meta-box-right">
                    <div class="section-kicker">Rincian Tagihan</div>
                    <table class="meta-line">
                        <tr>
                            <td class="key">Jenis Tagihan</td>
                            <td>: {{ $invoice->type?->label() ?? 'Bulanan' }}</td>
                        </tr>
                        <tr>
                            <td class="key">Paket Layanan</td>
                            <td>: {{ $invoice->customer?->package?->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="key">Periode</td>
                            <td>: {{ $invoice->period ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="key">Tanggal Terbit</td>
                            <td>: {{ $invoice->issued_at?->translatedFormat('d F Y') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="key">Jatuh Tempo</td>
                            <td>: <strong>{{ $invoice->due_date?->translatedFormat('d F Y') ?? '-' }}</strong></td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Tabel Rincian Item --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Uraian / Keterangan Layanan</th>
                <th class="text-center" style="width: 48px;">Qty</th>
                <th class="text-right" style="width: 105px;">Harga Satuan</th>
                <th class="text-right" style="width: 110px;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="text-center">{{ $item->qty }}</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($item->unit_price) }}</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Ringkasan & Instruksi Pembayaran --}}
    <div class="summary-layout">
        <div class="summary-left">
            @if ($invoice->notes)
                <div class="info-panel" style="margin-bottom: 8px;">
                    <div class="info-panel-title">Catatan</div>
                    <div>{{ $invoice->notes }}</div>
                </div>
            @endif

            @if ($invoice->remaining_amount > 0 && ($doorToDoorNote !== '' || $bankAccounts !== ''))
                <div class="info-panel">
                    <div class="info-panel-title">Metode Pembayaran</div>
                    @if ($doorToDoorNote !== '')
                        <div>{{ $doorToDoorNote }}</div>
                    @endif
                    @if ($bankAccounts !== '')
                        <div class="bank-lines">{{ $bankAccounts }}</div>
                    @endif
                </div>
            @elseif ($invoice->remaining_amount === 0 && $invoice->status->value === 'paid')
                <div class="info-panel">
                    <div class="info-panel-title">Keterangan</div>
                    <div>Tagihan ini telah dilunasi sepenuhnya. Terima kasih atas kepercayaan Anda menggunakan layanan {{ $businessName }}.</div>
                </div>
            @endif
        </div>

        <div class="summary-right">
            <table class="summary-table">
                <tr>
                    <td>Subtotal</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($invoice->subtotal) }}</td>
                </tr>
                @if ($invoice->discount_amount > 0)
                    <tr>
                        <td>Diskon</td>
                        <td class="text-right">- {{ \App\Support\Money::formatRupiah($invoice->discount_amount) }}</td>
                    </tr>
                @endif
                <tr class="divider">
                    <td><strong>Total Tagihan</strong></td>
                    <td class="text-right"><strong>{{ \App\Support\Money::formatRupiah($invoice->total) }}</strong></td>
                </tr>
                @if ($invoice->credit_applied_amount > 0)
                    <tr>
                        <td>Potong Saldo Pelanggan</td>
                        <td class="text-right">{{ \App\Support\Money::formatRupiah($invoice->credit_applied_amount) }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Sudah Dibayar</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($invoice->paid_amount) }}</td>
                </tr>
                <tr class="grand">
                    <td>SISA TAGIHAN</td>
                    <td class="text-right">{{ \App\Support\Money::formatRupiah($invoice->remaining_amount) }}</td>
                </tr>
            </table>
        </div>
    </div>

    {{-- Riwayat Pembayaran Tercatat --}}
    @if ($activeAllocations->isNotEmpty())
        <div class="history-block">
            <div class="history-title">Riwayat Pembayaran Tercatat</div>
            <table class="history-table">
                <thead>
                    <tr>
                        <th style="width: 135px;">No. Kwitansi</th>
                        <th style="width: 135px;">Tanggal Bayar</th>
                        <th>Metode</th>
                        <th class="text-right" style="width: 110px;">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activeAllocations as $alloc)
                        <tr>
                            <td><strong>{{ $alloc->payment->receipt_number }}</strong></td>
                            <td>{{ $alloc->payment->paid_at?->format('d/m/Y H:i') }} WIB</td>
                            <td>{{ $alloc->payment->method?->label() ?? '-' }}</td>
                            <td class="text-right">{{ \App\Support\Money::formatRupiah($alloc->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Tanda Tangan --}}
    <div class="sign-area">
        <div class="sign-left">
            Dokumen ini diterbitkan secara elektronik oleh sistem penagihan {{ $businessName }}.<br>
            Sah sebagai informasi tagihan resmi tanpa tanda tangan basah.
        </div>
        <div class="sign-right">
            Hormat kami,<br>
            <strong>{{ $businessName }}</strong>
            <div class="sign-space"></div>
            <div class="sign-line"></div>
            <span>Bagian Administrasi &amp; Keuangan</span>
        </div>
    </div>

    <div class="doc-footer">
        Invoice {{ $invoice->number }} · Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB
    </div>
</body>
</html>
