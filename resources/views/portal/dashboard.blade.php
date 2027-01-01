@php
    $unpaidTotal = (int) $openInvoices->sum(fn ($i) => $i->remaining_amount);
    $hasOverdue = $openInvoices->contains(fn ($i) => $i->is_overdue);
    $nextDue = $openInvoices->first()?->due_date?->translatedFormat('d M Y')
        ?? ('Tgl '.($customer->due_day ?? '-').' tiap bulan');
    $statusValue = $customer->status?->value ?? 'active';
    $activeTabDefault = $errors->hasAny(['category', 'description', 'requested_package_id']) ? 'bantuan' : 'tagihan';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pelanggan - {{ $businessName }}</title>
    <link rel="stylesheet" href="{{ asset('css/tantricell-select.css') }}?v=1">
    <style>
        :root {
            --p-bg: #f8fafc;
            --p-surface: #ffffff;
            --p-subtle: #f1f5f9;
            --p-border: #e2e8f0;
            --p-border-strong: #cbd5e1;
            --p-text: #0f172a;
            --p-muted: #64748b;
            --p-primary: #0369a1;
            --p-primary-hover: #075985;
            --p-ok-bg: #f0fdf4;
            --p-ok-border: #bbf7d0;
            --p-ok-text: #166534;
            --p-warn-bg: #fffbeb;
            --p-warn-border: #fde68a;
            --p-warn-text: #92400e;
            --p-err-bg: #fef2f2;
            --p-err-border: #fecaca;
            --p-err-text: #991b1b;
            --p-info-bg: #f0f9ff;
            --p-info-border: #bae6fd;
            --p-info-text: #075985;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --p-bg: #0a0c10;
                --p-surface: #11141a;
                --p-subtle: #191e27;
                --p-border: #232833;
                --p-border-strong: #323947;
                --p-text: #f1f5f9;
                --p-muted: #8b95a7;
                --p-primary: #0284c7;
                --p-primary-hover: #0369a1;
                --p-ok-bg: rgba(22, 163, 74, 0.14);
                --p-ok-border: rgba(74, 222, 128, 0.3);
                --p-ok-text: #86efac;
                --p-warn-bg: rgba(217, 119, 6, 0.14);
                --p-warn-border: rgba(251, 191, 36, 0.3);
                --p-warn-text: #fcd34d;
                --p-err-bg: rgba(220, 38, 38, 0.14);
                --p-err-border: rgba(248, 113, 113, 0.3);
                --p-err-text: #fca5a5;
                --p-info-bg: rgba(2, 132, 199, 0.14);
                --p-info-border: rgba(56, 189, 248, 0.3);
                --p-info-text: #7dd3fc;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--p-bg);
            color: var(--p-text);
            line-height: 1.45;
            font-size: 14px;
        }
        a { color: var(--p-primary); text-decoration: none; }
        a:hover { text-decoration: underline; }

        /* Top bar */
        .topbar {
            background: var(--p-surface);
            border-bottom: 1px solid var(--p-border);
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-inner {
            max-width: 960px;
            margin: 0 auto;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .mark {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--p-text);
            color: var(--p-surface);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: -0.04em;
            flex-shrink: 0;
        }
        .brand-title { font-size: 14px; font-weight: 700; letter-spacing: -0.015em; }
        .brand-sub { font-size: 12px; color: var(--p-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .btn-outline {
            background: var(--p-surface);
            color: var(--p-text);
            border: 1px solid var(--p-border-strong);
            border-radius: 7px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-outline:hover { background: var(--p-subtle); }

        /* Layout container */
        .wrap { max-width: 960px; margin: 0 auto; padding: 20px 18px 40px; display: grid; gap: 18px; }

        /* Alerts */
        .alert { padding: 11px 14px; border-radius: 8px; font-size: 13px; border: 1px solid; }
        .alert-ok { background: var(--p-ok-bg); border-color: var(--p-ok-border); color: var(--p-ok-text); }
        .alert-err { background: var(--p-err-bg); border-color: var(--p-err-border); color: var(--p-err-text); }

        /* Identity heading */
        .page-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 8px; }
        .page-head h1 { margin: 0; font-size: 21px; font-weight: 700; letter-spacing: -0.025em; }
        .page-head .code { font-size: 13px; color: var(--p-muted); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }

        /* KPI grid */
        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 760px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .kpi {
            background: var(--p-surface);
            border: 1px solid var(--p-border);
            border-radius: 10px;
            padding: 14px 15px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .kpi-label { font-size: 12px; color: var(--p-muted); font-weight: 500; }
        .kpi-value { font-size: 18px; font-weight: 700; letter-spacing: -0.02em; }
        .kpi-sub { font-size: 12px; color: var(--p-muted); }
        .val-danger { color: var(--p-err-text); }
        .val-ok { color: var(--p-ok-text); }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 4px;
            border-bottom: 1px solid var(--p-border);
            overflow-x: auto;
            scrollbar-width: none;
        }
        .tabs::-webkit-scrollbar { display: none; }
        .tab-btn {
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 600;
            color: var(--p-muted);
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .tab-btn:hover { color: var(--p-text); }
        .tab-btn.is-active { color: var(--p-text); border-bottom-color: var(--p-primary); }
        .tab-count {
            font-size: 11px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 999px;
            background: var(--p-subtle);
            color: var(--p-muted);
        }
        .tab-panel { display: none; gap: 16px; }
        .tab-panel.is-active { display: grid; }

        /* Cards */
        .card {
            background: var(--p-surface);
            border: 1px solid var(--p-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .card-head {
            padding: 14px 18px;
            border-bottom: 1px solid var(--p-border);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .card-head h2 { margin: 0; font-size: 14px; font-weight: 700; }
        .card-head .hint { font-size: 12px; color: var(--p-muted); }
        .card-body { padding: 16px 18px; }

        /* Badges */
        .badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; border: 1px solid transparent; }
        .badge-ok { background: var(--p-ok-bg); color: var(--p-ok-text); border-color: var(--p-ok-border); }
        .badge-warn { background: var(--p-warn-bg); color: var(--p-warn-text); border-color: var(--p-warn-border); }
        .badge-err { background: var(--p-err-bg); color: var(--p-err-text); border-color: var(--p-err-border); }
        .badge-gray { background: var(--p-subtle); color: var(--p-muted); border-color: var(--p-border); }

        /* Bank box */
        .note-line { font-size: 13px; color: var(--p-muted); margin: 0; }
        .bank-box {
            margin-top: 12px;
            background: var(--p-subtle);
            border: 1px solid var(--p-border);
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }
        .bank-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 13px;
            white-space: pre-line;
            color: var(--p-text);
            margin: 0;
        }

        /* Forms - strict symmetric 2-column grid */
        .form-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 640px) { .form-grid-2 { grid-template-columns: 1fr; } }
        .field { display: flex; flex-direction: column; gap: 5px; }
        .field-full { grid-column: 1 / -1; }
        label { font-size: 12px; font-weight: 600; color: var(--p-text); }
        input[type="text"], input[type="number"], input[type="file"], select, textarea {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid var(--p-border-strong);
            border-radius: 8px;
            font-size: 13px;
            background: var(--p-surface);
            color: var(--p-text);
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--p-primary);
            box-shadow: 0 0 0 1px var(--p-primary);
        }
        input[type="file"] { padding: 6px 8px; font-size: 12px; }
        input[type="file"]::file-selector-button {
            margin-right: 10px;
            padding: 5px 11px;
            border: 1px solid var(--p-border-strong);
            border-radius: 6px;
            background: var(--p-subtle);
            color: var(--p-text);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        input[type="file"]::file-selector-button:hover { background: var(--p-border); }
        .form-actions { margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px; }
        button.primary {
            background: var(--p-primary);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 9px 16px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
        }
        button.primary:hover { background: var(--p-primary-hover); }

        /* Equal-height dual cards for Bantuan tab */
        .dual-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: stretch; }
        @media (max-width: 720px) { .dual-grid { grid-template-columns: 1fr; } }
        .dual-grid .card { display: flex; flex-direction: column; }
        .dual-grid .card-body { flex: 1 1 auto; display: flex; flex-direction: column; }
        .dual-grid form { flex: 1 1 auto; display: flex; flex-direction: column; gap: 12px; }
        .dual-grid .form-actions { margin-top: auto; padding-top: 4px; }

        /* Tables & empty states */
        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 520px; }
        th {
            padding: 10px 14px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--p-muted);
            background: var(--p-subtle);
            border-bottom: 1px solid var(--p-border);
        }
        td { padding: 11px 14px; border-bottom: 1px solid var(--p-border); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        .right { text-align: right; }
        .empty {
            padding: 26px 18px;
            text-align: center;
            color: var(--p-muted);
            font-size: 13px;
        }
        .empty strong { display: block; color: var(--p-text); font-weight: 600; margin-bottom: 3px; }
        .err-note { font-size: 11px; color: var(--p-err-text); margin-top: 3px; }
        .foot-copy { text-align: center; font-size: 12px; color: var(--p-muted); padding: 4px 0 8px; }
    </style>
</head>
<body class="tc-standalone">
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <span class="mark" aria-hidden="true">TC</span>
                <div style="min-width: 0;">
                    <div class="brand-title">{{ $businessName }}</div>
                    <div class="brand-sub">Portal Pelanggan</div>
                </div>
            </div>
            <form method="POST" action="{{ route('portal.logout') }}">
                @csrf
                <button type="submit" class="btn-outline">Keluar</button>
            </form>
        </div>
    </header>

    <main class="wrap">
        <div class="page-head">
            <h1>{{ $customer->name }}</h1>
            <span class="code">{{ $customer->code }} · {{ $customer->phone }}</span>
        </div>

        @if (isset($linkedCustomers) && $linkedCustomers->count() > 1)
            <section class="card" style="margin-bottom: 16px; padding: 12px 14px;" aria-label="Ganti akun layanan">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                    <strong style="font-size:13px;">Ganti Akun Layanan ({{ $linkedCustomers->count() }} akun terhubung)</strong>
                    <span style="font-size:12px;color:var(--p-muted);">Nomor WA: {{ $customer->phone }}</span>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    @foreach ($linkedCustomers as $linked)
                        @if ($linked->id === $customer->id)
                            <span style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;background:var(--p-primary);color:#fff;font-size:12.5px;font-weight:600;">
                                {{ $linked->name }} ({{ $linked->code }})
                            </span>
                        @else
                            <form method="POST" action="{{ route('portal.switch-account') }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="customer_id" value="{{ $linked->id }}">
                                <button type="submit" class="btn-outline" style="font-size:12.5px;padding:6px 12px;">
                                    {{ $linked->name }} ({{ $linked->code }})
                                </button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Ringkasan 4 KPI --}}
        <section class="kpi-grid" aria-label="Ringkasan layanan">
            <div class="kpi">
                <span class="kpi-label">Status Layanan</span>
                <span class="kpi-value">
                    <span class="badge {{ $statusValue === 'active' ? 'badge-ok' : ($statusValue === 'isolated' ? 'badge-err' : 'badge-gray') }}" style="font-size: 12px; padding: 3px 10px;">
                        {{ $customer->status->label() }}
                    </span>
                </span>
                <span class="kpi-sub">{{ $customer->package?->name ?? '-' }}</span>
            </div>
            <div class="kpi">
                <span class="kpi-label">Tagihan Belum Lunas</span>
                <span class="kpi-value {{ $hasOverdue ? 'val-danger' : ($unpaidTotal === 0 ? 'val-ok' : '') }}">
                    {{ \App\Support\Money::formatRupiah($unpaidTotal) }}
                </span>
                <span class="kpi-sub">{{ $openInvoices->count() }} tagihan terbuka</span>
            </div>
            <div class="kpi">
                <span class="kpi-label">Kelebihan Bayar</span>
                <span class="kpi-value">{{ \App\Support\Money::formatRupiah($customer->credit_balance) }}</span>
                <span class="kpi-sub">Otomatis memotong tagihan</span>
            </div>
            <div class="kpi">
                <span class="kpi-label">Jatuh Tempo</span>
                <span class="kpi-value" style="font-size: 16px;">{{ $nextDue }}</span>
                <span class="kpi-sub">{{ $customer->area?->name ?? 'Wilayah default' }}</span>
            </div>
        </section>

        {{-- Navigasi Tab --}}
        <nav class="tabs" role="tablist" aria-label="Menu portal">
            <button type="button" class="tab-btn {{ $activeTabDefault === 'tagihan' ? 'is-active' : '' }}" data-tab="tagihan">
                Tagihan &amp; Bayar
                @if ($openInvoices->count() > 0)
                    <span class="tab-count">{{ $openInvoices->count() }}</span>
                @endif
            </button>
            <button type="button" class="tab-btn" data-tab="riwayat">
                Riwayat Pembayaran
                @if ($payments->count() > 0)
                    <span class="tab-count">{{ $payments->count() }}</span>
                @endif
            </button>
            <button type="button" class="tab-btn {{ $activeTabDefault === 'bantuan' ? 'is-active' : '' }}" data-tab="bantuan">
                Lapor &amp; Ganti Paket
                @if ($tickets->count() + $packageRequests->count() > 0)
                    <span class="tab-count">{{ $tickets->count() + $packageRequests->count() }}</span>
                @endif
            </button>
        </nav>

        {{-- TAB 1: Tagihan & Bayar --}}
        <section class="tab-panel {{ $activeTabDefault === 'tagihan' ? 'is-active' : '' }}" data-panel="tagihan">
            <div class="card">
                <div class="card-head">
                    <h2>Tagihan Belum Lunas</h2>
                    <span class="hint">{{ $openInvoices->count() }} tagihan</span>
                </div>
                @if ($openInvoices->isEmpty())
                    <div class="empty">
                        <strong>Tidak ada tagihan yang belum lunas.</strong>
                        Terima kasih, pembayaran Anda sudah beres.
                    </div>
                @else
                    <div class="scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>No. Tagihan</th>
                                    <th>Periode</th>
                                    <th>Jatuh Tempo</th>
                                    <th class="right">Sisa Tagihan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($openInvoices as $inv)
                                    <tr>
                                        <td><a href="{{ $inv->public_url }}" target="_blank" rel="noopener" style="font-weight: 600;">{{ $inv->number }}</a></td>
                                        <td>{{ $inv->period ?? '-' }}</td>
                                        <td>{{ $inv->due_date?->translatedFormat('d M Y') }}</td>
                                        <td class="right"><strong>{{ \App\Support\Money::formatRupiah($inv->remaining_amount) }}</strong></td>
                                        <td>
                                            <span class="badge {{ $inv->is_overdue ? 'badge-err' : 'badge-warn' }}">
                                                {{ $inv->is_overdue ? 'Menunggak' : $inv->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Cara Pembayaran</h2>
                    <span class="hint">Tunai atau transfer manual</span>
                </div>
                <div class="card-body">
                    <p class="note-line">{{ $doorToDoorNote }}</p>
                    @if ($bankAccounts !== '')
                        <div class="bank-box">
                            <pre class="bank-text" id="bankText">{{ $bankAccounts }}</pre>
                            <button type="button" class="btn-outline" id="copyBankBtn">Salin</button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Konfirmasi Transfer Bank Manual</h2>
                    <span class="hint">Diverifikasi admin &rarr; kwitansi otomatis</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('portal.confirm-transfer') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-grid-2">
                            <div class="field">
                                <label for="invoice_id">Tagihan (opsional)</label>
                                <select id="invoice_id" name="invoice_id">
                                    <option value="" data-amount="{{ $openInvoices->first()?->remaining_amount ?? '' }}">Otomatis ke tagihan tertua</option>
                                    @foreach ($openInvoices as $inv)
                                        <option value="{{ $inv->id }}" data-amount="{{ $inv->remaining_amount }}">
                                            {{ $inv->number }} ({{ \App\Support\Money::formatRupiah($inv->remaining_amount) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="amount">Nominal Transfer (Rp)</label>
                                <input id="amount" name="amount" type="number" min="1000" value="{{ old('amount', $openInvoices->first()?->remaining_amount ?? '') }}" placeholder="Mis. 150000" required>
                            </div>
                            <div class="field">
                                <label for="bank_name">Bank / E-Wallet Pengirim</label>
                                <input id="bank_name" name="bank_name" type="text" placeholder="Contoh: BCA / BRI / Mandiri" value="{{ old('bank_name') }}" required>
                            </div>
                            <div class="field">
                                <label for="sender_name">Nama Pemilik Rekening Pengirim</label>
                                <input id="sender_name" name="sender_name" type="text" value="{{ old('sender_name', $customer->name) }}" required>
                            </div>
                            <div class="field">
                                <label for="proof">Bukti Transfer (JPG, PNG, WEBP, PDF · maks. 4 MB)</label>
                                <input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                            </div>
                            <div class="field">
                                <label for="note">Catatan (opsional)</label>
                                <input id="note" name="note" type="text" value="{{ old('note') }}" placeholder="Mis. bayar 2 bulan">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="primary">Kirim Bukti Transfer</button>
                        </div>
                    </form>
                </div>

                @if ($confirmations->isNotEmpty())
                    <div class="card-head" style="border-top: 1px solid var(--p-border);">
                        <h2>Status Konfirmasi Transfer</h2>
                        <span class="hint">{{ $confirmations->count() }} terakhir</span>
                    </div>
                    <div class="scroll">
                        <table>
                            <thead>
                                <tr><th>Tanggal</th><th>Bank / Pengirim</th><th class="right">Nominal</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($confirmations as $conf)
                                    <tr>
                                        <td>{{ $conf->created_at?->format('d M Y H:i') }}</td>
                                        <td>{{ $conf->bank_name }} · {{ $conf->sender_name }}</td>
                                        <td class="right">{{ \App\Support\Money::formatRupiah($conf->amount) }}</td>
                                        <td>
                                            <span class="badge {{ match($conf->status) { 'approved' => 'badge-ok', 'rejected' => 'badge-err', default => 'badge-warn' } }}">
                                                {{ $conf->status_label }}
                                            </span>
                                            @if ($conf->rejection_reason)
                                                <div class="err-note">{{ $conf->rejection_reason }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        {{-- TAB 2: Riwayat Pembayaran --}}
        <section class="tab-panel" data-panel="riwayat">
            <div class="card">
                <div class="card-head">
                    <h2>Riwayat Pembayaran</h2>
                    <span class="hint">{{ $payments->count() }} transaksi terakhir</span>
                </div>
                @if ($payments->isEmpty())
                    <div class="empty">
                        <strong>Belum ada riwayat pembayaran.</strong>
                        Transaksi yang sudah terverifikasi akan muncul di sini.
                    </div>
                @else
                    <div class="scroll">
                        <table>
                            <thead>
                                <tr><th>No. Kwitansi</th><th>Tanggal</th><th>Metode</th><th class="right">Nominal</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $pay)
                                    <tr>
                                        <td style="font-family: ui-monospace, monospace; font-weight: 600;">{{ $pay->receipt_number }}</td>
                                        <td>{{ $pay->paid_at?->format('d M Y H:i') }}</td>
                                        <td>{{ $pay->method?->label() }}</td>
                                        <td class="right"><strong>{{ \App\Support\Money::formatRupiah($pay->amount) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Arsip Tagihan</h2>
                    <span class="hint">12 tagihan terakhir</span>
                </div>
                @if ($allInvoices->isEmpty())
                    <div class="empty">Belum ada tagihan yang diterbitkan.</div>
                @else
                    <div class="scroll">
                        <table>
                            <thead>
                                <tr><th>No. Tagihan</th><th>Periode</th><th>Jatuh Tempo</th><th class="right">Total</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($allInvoices as $inv)
                                    <tr>
                                        <td><a href="{{ $inv->public_url }}" target="_blank" rel="noopener" style="font-weight: 600;">{{ $inv->number }}</a></td>
                                        <td>{{ $inv->period ?? '-' }}</td>
                                        <td>{{ $inv->due_date?->translatedFormat('d M Y') }}</td>
                                        <td class="right">{{ \App\Support\Money::formatRupiah($inv->total) }}</td>
                                        <td>
                                            <span class="badge {{ match($inv->status?->value) { 'paid' => 'badge-ok', 'cancelled' => 'badge-gray', default => ($inv->is_overdue ? 'badge-err' : 'badge-warn') } }}">
                                                {{ $inv->status?->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        {{-- TAB 3: Lapor Gangguan & Ganti Paket --}}
        <section class="tab-panel {{ $activeTabDefault === 'bantuan' ? 'is-active' : '' }}" data-panel="bantuan">
            <div class="dual-grid">
                <div class="card">
                    <div class="card-head">
                        <h2>Lapor Gangguan</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.report-issue') }}">
                            @csrf
                            <div class="field">
                                <label for="category">Kategori</label>
                                <select id="category" name="category" required>
                                    <option value="Koneksi Putus / LOS">Koneksi Putus / LOS</option>
                                    <option value="Internet Lambat">Internet Lambat</option>
                                    <option value="Router / Modem Bermasalah">Router / Modem Bermasalah</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="description">Deskripsi Gangguan</label>
                                <textarea id="description" name="description" rows="4" placeholder="Ceritakan kendala yang dialami (mis. lampu LOS merah sejak pagi)..." required></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="primary">Kirim Laporan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <h2>Ajukan Ganti Paket</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.request-package') }}">
                            @csrf
                            <div class="field">
                                <label for="requested_package_id">Pilih Paket Baru</label>
                                <select id="requested_package_id" name="requested_package_id" required>
                                    @foreach ($packages as $pkg)
                                        <option value="{{ $pkg->id }}" @disabled($pkg->id === $customer->package_id)>
                                            {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps · {{ \App\Support\Money::formatRupiah($pkg->price) }})
                                            {{ $pkg->id === $customer->package_id ? ' -  Paket saat ini' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="pkg_note">Catatan (opsional)</label>
                                <textarea id="pkg_note" name="note" rows="4" placeholder="Mis. mulai berlaku bulan depan..."></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="primary">Ajukan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Status Tiket &amp; Pengajuan Paket</h2>
                </div>
                @if ($tickets->isEmpty() && $packageRequests->isEmpty())
                    <div class="empty">
                        <strong>Belum ada tiket atau pengajuan.</strong>
                        Laporan gangguan maupun permintaan ganti paket akan tampil di sini.
                    </div>
                @else
                    <div class="scroll">
                        <table>
                            <thead><tr><th>Jenis</th><th>Keterangan</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($tickets as $t)
                                    <tr>
                                        <td style="font-weight: 600;">Tiket {{ $t->code }}</td>
                                        <td>{{ $t->category }} - {{ \Illuminate\Support\Str::limit($t->description, 70) }}</td>
                                        <td><span class="badge badge-gray">{{ $t->status->label() }}</span></td>
                                    </tr>
                                @endforeach
                                @foreach ($packageRequests as $pr)
                                    <tr>
                                        <td style="font-weight: 600;">Ganti Paket</td>
                                        <td>{{ $pr->currentPackage?->name ?? '-' }} &rarr; {{ $pr->requestedPackage?->name ?? '-' }}</td>
                                        <td>
                                            <span class="badge {{ match($pr->status) { 'approved' => 'badge-ok', 'rejected' => 'badge-err', default => 'badge-warn' } }}">
                                                {{ $pr->status_label }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <div class="foot-copy">&copy; {{ date('Y') }} {{ $businessName }} · Pembayaran door-to-door &amp; transfer manual</div>
    </main>

    <x-tc-toast />
    <script src="{{ asset('js/tantricell-select.js') }}?v=2" defer></script>
    <script>
        (function () {
            const buttons = document.querySelectorAll('.tab-btn');
            const panels = document.querySelectorAll('.tab-panel');
            function activate(tab) {
                buttons.forEach((b) => b.classList.toggle('is-active', b.dataset.tab === tab));
                panels.forEach((p) => p.classList.toggle('is-active', p.dataset.panel === tab));
                if (history.replaceState) {
                    history.replaceState(null, '', '#' + tab);
                }
            }
            buttons.forEach((b) => b.addEventListener('click', () => activate(b.dataset.tab)));
            const hash = (window.location.hash || '').replace('#', '');
            if (hash && document.querySelector('.tab-btn[data-tab="' + hash + '"]')) {
                activate(hash);
            }

            const invoiceSelect = document.getElementById('invoice_id');
            const amountInput = document.getElementById('amount');
            if (invoiceSelect && amountInput) {
                invoiceSelect.addEventListener('change', function () {
                    const opt = this.options[this.selectedIndex];
                    const amt = opt ? opt.getAttribute('data-amount') : '';
                    if (amt) amountInput.value = amt;
                });
            }

            const copyBtn = document.getElementById('copyBankBtn');
            const bankText = document.getElementById('bankText');
            if (copyBtn && bankText && navigator.clipboard) {
                copyBtn.addEventListener('click', function () {
                    navigator.clipboard.writeText(bankText.textContent.trim()).then(() => {
                        const old = copyBtn.textContent;
                        copyBtn.textContent = 'Disalin';
                        setTimeout(() => { copyBtn.textContent = old; }, 1500);
                    }).catch(() => {});
                });
            }
        })();
    </script>
</body>
</html>
