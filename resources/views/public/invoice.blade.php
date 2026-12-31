@php
    $activeAllocations = $invoice->allocations->filter(fn ($a) => $a->payment && ! $a->payment->isVoided());
    $statusBadgeClass = $invoice->is_overdue ? 'badge-err' : match ($invoice->status->value) {
        'paid' => 'badge-ok',
        'partial' => 'badge-warn',
        'cancelled' => 'badge-gray',
        default => 'badge-err',
    };
    $statusText = $invoice->is_overdue ? 'Menunggak' : $invoice->status->label();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tagihan {{ $invoice->number }} - {{ $businessName }}</title>
    <style>
        :root {
            --i-bg: #f8fafc;
            --i-surface: #ffffff;
            --i-subtle: #f1f5f9;
            --i-border: #e2e8f0;
            --i-border-strong: #cbd5e1;
            --i-text: #0f172a;
            --i-muted: #64748b;
            --i-primary: #0369a1;
            --i-primary-hover: #075985;
            --i-ok-bg: #f0fdf4;
            --i-ok-border: #bbf7d0;
            --i-ok-text: #166534;
            --i-warn-bg: #fffbeb;
            --i-warn-border: #fde68a;
            --i-warn-text: #92400e;
            --i-err-bg: #fef2f2;
            --i-err-border: #fecaca;
            --i-err-text: #991b1b;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --i-bg: #0a0c10;
                --i-surface: #11141a;
                --i-subtle: #191e27;
                --i-border: #232833;
                --i-border-strong: #323947;
                --i-text: #f1f5f9;
                --i-muted: #8b95a7;
                --i-primary: #0284c7;
                --i-primary-hover: #0369a1;
                --i-ok-bg: rgba(22, 163, 74, 0.14);
                --i-ok-border: rgba(74, 222, 128, 0.3);
                --i-ok-text: #86efac;
                --i-warn-bg: rgba(217, 119, 6, 0.14);
                --i-warn-border: rgba(251, 191, 36, 0.3);
                --i-warn-text: #fcd34d;
                --i-err-bg: rgba(220, 38, 38, 0.14);
                --i-err-border: rgba(248, 113, 113, 0.3);
                --i-err-text: #fca5a5;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--i-bg);
            color: var(--i-text);
            padding: 24px 16px 40px;
            font-size: 14px;
            line-height: 1.45;
        }
        .wrap { max-width: 720px; margin: 0 auto; display: grid; gap: 14px; }

        /* Action toolbar (hidden on print) */
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .toolbar-right { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid var(--i-border-strong);
            background: var(--i-surface);
            color: var(--i-text);
        }
        .btn:hover { background: var(--i-subtle); }
        .btn-primary {
            background: var(--i-primary);
            border-color: var(--i-primary);
            color: #ffffff;
        }
        .btn-primary:hover { background: var(--i-primary-hover); border-color: var(--i-primary-hover); }

        /* Paper sheet */
        .sheet {
            background: var(--i-surface);
            border: 1px solid var(--i-border);
            border-radius: 12px;
            overflow: hidden;
        }
        .sheet-head {
            padding: 24px 28px 20px;
            border-bottom: 1px solid var(--i-border);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }
        .brand { display: flex; align-items: center; gap: 11px; }
        .mark {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: var(--i-text);
            color: var(--i-surface);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: -0.04em;
            flex-shrink: 0;
        }
        .brand-name { font-size: 17px; font-weight: 700; letter-spacing: -0.02em; margin: 0; }
        .brand-sub { font-size: 12px; color: var(--i-muted); margin-top: 1px; }
        .inv-meta-right { text-align: right; }
        @media (max-width: 520px) { .inv-meta-right { text-align: left; } }
        .inv-type { font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--i-muted); }
        .inv-no {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 15px;
            font-weight: 700;
            margin: 2px 0 7px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            border: 1px solid transparent;
        }
        .badge-ok { background: var(--i-ok-bg); color: var(--i-ok-text); border-color: var(--i-ok-border); }
        .badge-warn { background: var(--i-warn-bg); color: var(--i-warn-text); border-color: var(--i-warn-border); }
        .badge-err { background: var(--i-err-bg); color: var(--i-err-text); border-color: var(--i-err-border); }
        .badge-gray { background: var(--i-subtle); color: var(--i-muted); border-color: var(--i-border); }

        .sheet-body { padding: 22px 28px 24px; display: grid; gap: 20px; }
        @media (max-width: 560px) { .sheet-head, .sheet-body, .sheet-foot { padding-left: 18px; padding-right: 18px; } }

        .alert-err {
            background: var(--i-err-bg);
            border: 1px solid var(--i-err-border);
            color: var(--i-err-text);
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
        }

        /* Balanced 3-column metadata */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--i-border);
        }
        @media (max-width: 600px) { .meta-grid { grid-template-columns: 1fr; gap: 12px; } }
        .meta-label { font-size: 11px; font-weight: 700; color: var(--i-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 4px; }
        .meta-value { font-size: 14px; font-weight: 600; color: var(--i-text); }
        .meta-sub { font-size: 12px; color: var(--i-muted); margin-top: 2px; }

        /* Items table */
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; font-variant-numeric: tabular-nums; }
        th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--i-muted);
            border-bottom: 1px solid var(--i-border-strong);
            padding: 8px 6px;
        }
        td { padding: 11px 6px; border-bottom: 1px solid var(--i-border); }
        .right { text-align: right; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }

        /* Summary block aligned cleanly right on desktop */
        .summary-wrap { display: flex; justify-content: flex-end; }
        .summary { width: 100%; max-width: 310px; display: grid; gap: 7px; font-variant-numeric: tabular-nums; }
        .summary-row { display: flex; justify-content: space-between; font-size: 13.5px; color: var(--i-muted); }
        .summary-row span:last-child, .summary-row strong { color: var(--i-text); }
        .summary-divider { border-top: 1px solid var(--i-border); margin: 3px 0; }
        .summary-total { font-size: 16px; font-weight: 700; color: var(--i-text); padding-top: 2px; }
        .summary-total .amount-due { color: var(--i-err-text); }
        .summary-total .amount-paid { color: var(--i-ok-text); }

        /* Secondary panels */
        .panel {
            background: var(--i-subtle);
            border: 1px solid var(--i-border);
            border-radius: 9px;
            padding: 14px 16px;
        }
        .panel-head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        .panel h3 { margin: 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--i-text); }
        .panel table td { border-bottom-color: var(--i-border); padding: 8px 4px; font-size: 13px; }
        .panel table tbody tr:last-child td { border-bottom: none; }
        .bank-box {
            margin-top: 8px;
            background: var(--i-surface);
            border: 1px solid var(--i-border);
            border-radius: 7px;
            padding: 10px 12px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }
        .bank-text { margin: 0; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; white-space: pre-line; color: var(--i-text); }

        .sheet-foot {
            border-top: 1px solid var(--i-border);
            padding: 14px 28px;
            font-size: 12px;
            color: var(--i-muted);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
        }

        /* Print styles for crisp A4 PDF saving */
        @media print {
            body { background: #ffffff !important; color: #0f172a !important; padding: 0; }
            .toolbar, .no-print { display: none !important; }
            .wrap { max-width: 100%; }
            .sheet { border: none; border-radius: 0; }
            .panel { background: #f8fafc !important; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="toolbar">
            <a href="{{ route('portal.login') }}" class="btn">Portal Pelanggan</a>
            <div class="toolbar-right">
                <button type="button" class="btn" id="copyLinkBtn">Salin Tautan</button>
                <a href="{{ route('public.invoice.pdf', $invoice->public_token) }}" class="btn btn-primary">Unduh PDF Resmi</a>
            </div>
        </div>

        <article class="sheet">
            <header class="sheet-head">
                <div class="brand">
                    <span class="mark" aria-hidden="true">TC</span>
                    <div>
                        <h1 class="brand-name">{{ $businessName }}</h1>
                        <div class="brand-sub">Layanan Internet RT/RW Net</div>
                    </div>
                </div>
                <div class="inv-meta-right">
                    <div class="inv-type">Tagihan</div>
                    <div class="inv-no">{{ $invoice->number }}</div>
                    <span class="badge {{ $statusBadgeClass }}">{{ $statusText }}</span>
                </div>
            </header>

            <div class="sheet-body">
                @if ($invoice->is_overdue)
                    <div class="alert-err">
                        Tagihan ini melewati tanggal jatuh tempo ({{ $invoice->due_date?->translatedFormat('d F Y') }}). Mohon segera selesaikan pembayaran agar layanan tetap aktif.
                    </div>
                @endif

                <div class="meta-grid">
                    <div>
                        <div class="meta-label">Pelanggan</div>
                        <div class="meta-value">{{ $invoice->customer?->name }}</div>
                        <div class="meta-sub">{{ $invoice->customer?->code }} · {{ $maskedPhone }}</div>
                    </div>
                    <div>
                        <div class="meta-label">Paket &amp; Periode</div>
                        <div class="meta-value">{{ $invoice->customer?->package?->name ?? '-' }}</div>
                        <div class="meta-sub">Periode {{ $invoice->period ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="meta-label">Jatuh Tempo</div>
                        <div class="meta-value">{{ $invoice->due_date?->translatedFormat('d F Y') }}</div>
                        <div class="meta-sub">{{ $invoice->customer?->area?->name ?? 'Diterbitkan '.$invoice->issued_at?->format('d/m/Y') }}</div>
                    </div>
                </div>

                <div>
                    <table>
                        <thead>
                            <tr>
                                <th>Rincian</th>
                                <th class="right" style="width: 72px;">Qty</th>
                                <th class="right" style="width: 150px;">Nominal</th>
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
                </div>

                <div class="summary-wrap">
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
                        @if ($invoice->credit_applied_amount > 0)
                            <div class="summary-row">
                                <span>Potong Saldo</span>
                                <span>{{ \App\Support\Money::formatRupiah($invoice->credit_applied_amount) }}</span>
                            </div>
                        @endif
                        <div class="summary-row">
                            <span>Sudah Dibayar</span>
                            <span>{{ \App\Support\Money::formatRupiah($invoice->paid_amount) }}</span>
                        </div>
                        <div class="summary-divider"></div>
                        <div class="summary-row summary-total">
                            <span>Sisa Tagihan</span>
                            <span class="{{ $invoice->remaining_amount > 0 ? 'amount-due' : 'amount-paid' }}">
                                {{ \App\Support\Money::formatRupiah($invoice->remaining_amount) }}
                            </span>
                        </div>
                    </div>
                </div>

                @if ($activeAllocations->isNotEmpty())
                    <section class="panel">
                        <div class="panel-head">
                            <h3>Riwayat Pembayaran Tercatat</h3>
                        </div>
                        <table>
                            <tbody>
                                @foreach ($activeAllocations as $alloc)
                                    <tr>
                                        <td class="mono" style="font-weight: 600;">{{ $alloc->payment->receipt_number }}</td>
                                        <td style="color: var(--i-muted);">{{ $alloc->payment->paid_at?->format('d/m/Y H:i') }} · {{ $alloc->payment->method?->label() }}</td>
                                        <td class="right"><strong>{{ \App\Support\Money::formatRupiah($alloc->amount) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                @endif

                @if ($invoice->notes)
                    <div style="font-size: 13px; color: var(--i-muted);">
                        <strong style="color: var(--i-text);">Catatan:</strong> {{ $invoice->notes }}
                    </div>
                @endif

                @if ($invoice->remaining_amount > 0 && ($doorToDoorNote !== '' || $bankAccounts !== ''))
                    <section class="panel no-print">
                        <div class="panel-head">
                            <h3>Cara Pembayaran</h3>
                        </div>
                        @if ($doorToDoorNote !== '')
                            <p style="font-size: 13px; margin: 0; color: var(--i-muted);">{{ $doorToDoorNote }}</p>
                        @endif
                        @if ($bankAccounts !== '')
                            <div class="bank-box">
                                <pre class="bank-text" id="bankText">{{ $bankAccounts }}</pre>
                                <button type="button" class="btn" id="copyBankBtn" style="padding: 5px 10px; font-size: 12px;">Salin</button>
                            </div>
                        @endif
                        <div style="margin-top: 12px;">
                            <a href="{{ route('portal.login') }}" class="btn btn-primary">
                                Sudah Transfer? Konfirmasi di Portal Pelanggan
                            </a>
                        </div>
                    </section>
                @endif
            </div>

            <footer class="sheet-foot">
                <span>Halaman resmi informasi tagihan {{ $businessName }}.</span>
                <span>Tidak memerlukan login.</span>
            </footer>
        </article>
    </div>

    <script>
        (function () {
            const copyLinkBtn = document.getElementById('copyLinkBtn');
            if (copyLinkBtn && navigator.clipboard) {
                copyLinkBtn.addEventListener('click', function () {
                    navigator.clipboard.writeText(window.location.href).then(() => {
                        const old = copyLinkBtn.textContent;
                        copyLinkBtn.textContent = 'Tautan Disalin';
                        setTimeout(() => { copyLinkBtn.textContent = old; }, 1500);
                    }).catch(() => {});
                });
            }

            const copyBankBtn = document.getElementById('copyBankBtn');
            const bankText = document.getElementById('bankText');
            if (copyBankBtn && bankText && navigator.clipboard) {
                copyBankBtn.addEventListener('click', function () {
                    navigator.clipboard.writeText(bankText.textContent.trim()).then(() => {
                        const old = copyBankBtn.textContent;
                        copyBankBtn.textContent = 'Disalin';
                        setTimeout(() => { copyBankBtn.textContent = old; }, 1500);
                    }).catch(() => {});
                });
            }
        })();
    </script>
</body>
</html>
