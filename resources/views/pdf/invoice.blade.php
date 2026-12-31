@php
    $activeAllocations = $invoice->allocations->filter(fn ($a) => $a->payment && ! $a->payment->isVoided());
    $statusLabel = $invoice->is_overdue ? 'MENUNGGAK' : strtoupper($invoice->status->label());
    $statusColor = $invoice->is_overdue ? '#991b1b' : match ($invoice->status->value) {
        'paid' => '#166534',
        'partial' => '#92400e',
        'cancelled' => '#475569',
        default => '#991b1b',
    };
    $statusBg = $invoice->is_overdue ? '#fef2f2' : match ($invoice->status->value) {
        'paid' => '#f0fdf4',
        'partial' => '#fffbeb',
        'cancelled' => '#f1f5f9',
        default => '#fef2f2',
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
            margin: 16mm 18mm 20mm 18mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #111827;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }
        table {
            border-collapse: separate;
            border-spacing: 0;
        }

        /* Kop Surat Resmi */
        .letterhead {
            width: 100%;
            border-bottom: 1.8pt solid #0f172a;
            margin-bottom: 18px;
        }
        .letterhead td {
            padding: 0 0 12px 0;
            vertical-align: top;
        }
        .company-name {
            font-size: 17px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.4px;
            margin: 0;
            line-height: 1.2;
        }
        .company-tagline {
            font-size: 9px;
            color: #475569;
            margin-top: 3px;
        }
        .company-contact {
            font-size: 8.3px;
            color: #64748b;
            margin-top: 3px;
        }
        .doc-title {
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 2.2px;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }
        .doc-number {
            font-size: 9.5px;
            color: #334155;
            margin-top: 3px;
        }
        .stamp-wrap {
            margin-top: 6px;
        }
        .stamp {
            display: inline-block;
            padding: 2.5px 9px;
            border: 1pt solid {{ $statusBorder }};
            background-color: {{ $statusBg }};
            color: {{ $statusColor }};
            font-size: 8.2px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* Blok Info Pelanggan & Tagihan */
        .meta-outer {
            width: 100%;
            margin-bottom: 20px;
        }
        .meta-outer > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }
        .meta-col-left {
            padding-right: 16px;
        }
        .meta-col-right {
            padding-left: 16px;
            border-left: 0.75pt solid #cbd5e1;
        }
        .section-kicker {
            font-size: 7.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            margin-bottom: 6px;
        }
        .cust-name {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .kv {
            width: 100%;
        }
        .kv td {
            padding: 1.8px 0;
            font-size: 9px;
            vertical-align: top;
            line-height: 1.38;
        }
        .kv td.k {
            width: 82px;
            color: #475569;
        }
        .kv td.s {
            width: 9px;
            color: #64748b;
            text-align: center;
        }
        .kv td.v {
            color: #0f172a;
        }

        /* Tabel Rincian Item */
        .items-table {
            width: 100%;
            margin-bottom: 18px;
        }
        .items-table thead tr th {
            color: #0f172a;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            border-top: 1pt solid #0f172a;
            border-bottom: 1pt solid #0f172a;
            border-left: 0;
            border-right: 0;
            text-align: left;
            background-color: #f1f5f9;
        }
        .items-table tbody td {
            padding: 9px 10px;
            border-bottom: 0.75pt solid #cbd5e1;
            font-size: 9.2px;
            vertical-align: top;
            color: #111827;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }

        /* Ringkasan & Keterangan */
        .summary-outer {
            width: 100%;
            margin-bottom: 24px;
        }
        .summary-outer > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }
        .summary-left-cell {
            width: 50%;
        }
        .summary-spacer-cell {
            width: 24px;
        }
        .summary-right-cell {
            width: 46%;
        }
        .info-panel {
            border: 0.75pt solid #cbd5e1;
            background-color: #f8fafc;
            padding: 11px 13px;
            font-size: 8.7px;
            line-height: 1.5;
            color: #334155;
        }
        .info-panel-title {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .bank-lines {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 8.4px;
            white-space: pre-line;
            margin-top: 5px;
            color: #0f172a;
            line-height: 1.45;
        }
        .summary-table {
            width: 100%;
        }
        .summary-table td {
            padding: 5px 8px;
            font-size: 9.2px;
            color: #334155;
        }
        .summary-table td.val {
            text-align: right;
            color: #0f172a;
            white-space: nowrap;
        }
        .summary-table tr.row-total td {
            border-top: 0.75pt solid #cbd5e1;
            padding-top: 6px;
            padding-bottom: 6px;
            color: #0f172a;
            font-weight: bold;
        }
        .grand-box {
            margin-top: 4px;
            background-color: #f1f5f9;
            border-top: 1.2pt solid #0f172a;
            border-bottom: 1.2pt solid #0f172a;
            padding: 7px 8px;
        }
        .grand-box table {
            width: 100%;
        }
        .grand-box td {
            padding: 0;
            font-size: 10.2px;
            font-weight: bold;
            color: #0f172a;
            background-color: transparent;
        }

        /* Riwayat Pembayaran */
        .history-block {
            margin-bottom: 30px;
        }
        .history-title {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #334155;
            margin-bottom: 6px;
        }
        .history-table {
            width: 100%;
        }
        .history-table thead tr {
            background-color: #f8fafc;
        }
        .history-table thead th {
            font-size: 7.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            padding: 6px 9px;
            border-top: 0.75pt solid #cbd5e1;
            border-bottom: 0.75pt solid #cbd5e1;
            text-align: left;
            background-color: #f8fafc;
        }
        .history-table tbody td {
            padding: 7px 9px;
            border-bottom: 0.75pt solid #e2e8f0;
            font-size: 8.8px;
            color: #111827;
        }

        /* Tanda Tangan Sejajar Rapi */
        .sign-outer {
            width: 100%;
            margin-top: 10px;
        }
        .sign-outer > tbody > tr > td {
            vertical-align: bottom;
            padding: 0;
        }
        .sign-note {
            width: 58%;
            font-size: 8.2px;
            color: #64748b;
            line-height: 1.5;
            padding-right: 16px;
        }
        .sign-cell {
            width: 42%;
            text-align: right;
        }
        .sign-box {
            width: 190px;
            margin-left: auto;
            margin-right: 0;
        }
        .sign-box td {
            text-align: center;
            padding: 0;
            font-size: 8.8px;
            color: #111827;
        }
        .sign-box td.gap {
            height: 46px;
        }
        .sign-box td.role {
            border-top: 0.75pt solid #334155;
            padding-top: 4px;
            font-size: 8.5px;
            color: #334155;
        }

        /* Footer fixed rapi di bawah halaman A4 */
        .doc-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            border-top: 0.6pt solid #cbd5e1;
            padding-top: 5px;
            font-size: 7.8px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="doc-footer">
        Invoice {{ $invoice->number }} &middot; {{ $businessName }} &middot; Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB
    </div>

    {{-- Kop Surat Resmi --}}
    <table class="letterhead">
        <tr>
            <td style="width: 60%;">
                <p class="company-name">{{ strtoupper($businessName) }}</p>
                <div class="company-tagline">Layanan Internet RT/RW Net</div>
                @if ($businessAddress !== '' || $businessPhone !== '')
                    <div class="company-contact">
                        {{ implode(' · ', array_filter([$businessAddress, $businessPhone !== '' ? "Telp/WA: {$businessPhone}" : null])) }}
                    </div>
                @endif
            </td>
            <td style="width: 40%; text-align: right;">
                <p class="doc-title">INVOICE</p>
                <div class="doc-number">No. <strong>{{ $invoice->number }}</strong></div>
                <div class="stamp-wrap"><span class="stamp">{{ $statusLabel }}</span></div>
            </td>
        </tr>
    </table>

    {{-- Metadata Pelanggan & Tagihan --}}
    <table class="meta-outer">
        <tbody>
            <tr>
                <td>
                    <div class="meta-col-left">
                        <div class="section-kicker">Ditagihkan Kepada</div>
                        <div class="cust-name">{{ $invoice->customer?->name ?? '-' }}</div>
                        <table class="kv">
                            <tr>
                                <td class="k">ID Pelanggan</td>
                                <td class="s">:</td>
                                <td class="v">{{ $invoice->customer?->code ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Telepon / WA</td>
                                <td class="s">:</td>
                                <td class="v">{{ $maskedPhone }}</td>
                            </tr>
                            @if ($invoice->customer?->area?->display_name)
                                <tr>
                                    <td class="k">Wilayah</td>
                                    <td class="s">:</td>
                                    <td class="v">{{ $invoice->customer->area->display_name }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </td>
                <td>
                    <div class="meta-col-right">
                        <div class="section-kicker">Rincian Tagihan</div>
                        <table class="kv">
                            <tr>
                                <td class="k">Jenis Tagihan</td>
                                <td class="s">:</td>
                                <td class="v">{{ $invoice->type?->label() ?? 'Bulanan' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Paket Layanan</td>
                                <td class="s">:</td>
                                <td class="v">{{ $invoice->customer?->package?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Periode</td>
                                <td class="s">:</td>
                                <td class="v">{{ $invoice->period ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Tanggal Terbit</td>
                                <td class="s">:</td>
                                <td class="v">{{ $invoice->issued_at?->translatedFormat('d F Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Jatuh Tempo</td>
                                <td class="s">:</td>
                                <td class="v"><strong>{{ $invoice->due_date?->translatedFormat('d F Y') ?? '-' }}</strong></td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Tabel Rincian Item --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 34px;">No</th>
                <th>Uraian / Keterangan Layanan</th>
                <th class="text-center" style="width: 52px;">Qty</th>
                <th class="text-right nowrap" style="width: 112px;">Harga Satuan</th>
                <th class="text-right nowrap" style="width: 112px;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="text-center">{{ $item->qty }}</td>
                    <td class="text-right nowrap">{{ \App\Support\Money::formatRupiah($item->unit_price) }}</td>
                    <td class="text-right nowrap">{{ \App\Support\Money::formatRupiah($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Ringkasan & Keterangan --}}
    <table class="summary-outer">
        <tbody>
            <tr>
                <td class="summary-left-cell">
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
                </td>

                <td class="summary-spacer-cell"></td>

                <td class="summary-right-cell">
                    <table class="summary-table">
                        <tr>
                            <td>Subtotal</td>
                            <td class="val">{{ \App\Support\Money::formatRupiah($invoice->subtotal) }}</td>
                        </tr>
                        @if ($invoice->discount_amount > 0)
                            <tr>
                                <td>Diskon</td>
                                <td class="val">- {{ \App\Support\Money::formatRupiah($invoice->discount_amount) }}</td>
                            </tr>
                        @endif
                        <tr class="row-total">
                            <td>Total Tagihan</td>
                            <td class="val">{{ \App\Support\Money::formatRupiah($invoice->total) }}</td>
                        </tr>
                        @if ($invoice->credit_applied_amount > 0)
                            <tr>
                                <td>Potong Saldo</td>
                                <td class="val">{{ \App\Support\Money::formatRupiah($invoice->credit_applied_amount) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td>Sudah Dibayar</td>
                            <td class="val">{{ \App\Support\Money::formatRupiah($invoice->paid_amount) }}</td>
                        </tr>
                    </table>
                    <div class="grand-box">
                        <table>
                            <tr>
                                <td>SISA TAGIHAN</td>
                                <td style="text-align: right; white-space: nowrap;">{{ \App\Support\Money::formatRupiah($invoice->remaining_amount) }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Riwayat Pembayaran Tercatat --}}
    @if ($activeAllocations->isNotEmpty())
        <div class="history-block">
            <div class="history-title">Riwayat Pembayaran Tercatat</div>
            <table class="history-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">No. Kwitansi</th>
                        <th style="width: 140px;">Tanggal Bayar</th>
                        <th>Metode</th>
                        <th class="text-right nowrap" style="width: 112px;">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activeAllocations as $alloc)
                        <tr>
                            <td><strong>{{ $alloc->payment->receipt_number }}</strong></td>
                            <td>{{ $alloc->payment->paid_at?->format('d/m/Y H:i') }} WIB</td>
                            <td>{{ $alloc->payment->method?->label() ?? '-' }}</td>
                            <td class="text-right nowrap">{{ \App\Support\Money::formatRupiah($alloc->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Tanda Tangan --}}
    <table class="sign-outer">
        <tbody>
            <tr>
                <td class="sign-note">
                    Dokumen ini diterbitkan secara elektronik oleh sistem penagihan {{ $businessName }}.<br>
                    Sah sebagai informasi tagihan resmi tanpa tanda tangan basah.
                </td>
                <td class="sign-cell">
                    <table class="sign-box">
                        <tr>
                            <td>Hormat kami,</td>
                        </tr>
                        <tr>
                            <td style="padding-top: 2px;"><strong>{{ $businessName }}</strong></td>
                        </tr>
                        <tr>
                            <td class="gap"></td>
                        </tr>
                        <tr>
                            <td class="role">Bagian Administrasi &amp; Keuangan</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
