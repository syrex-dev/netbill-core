<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Mode Lapangan - {{ $businessName }}</title>
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('tc_pwa_theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) {
                    document.documentElement.setAttribute('data-theme', 'light');
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root,
        [data-theme="light"] {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --subtle: #f8fafc;
            --border: #e2e8f0;
            --border-strong: #cbd5e1;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #0369a1;
            --primary-soft: #e0f2fe;
            --primary-text: #075985;
            --ok: #15803d;
            --ok-soft: #dcfce7;
            --warn: #b45309;
            --warn-soft: #fef3c7;
            --danger: #b91c1c;
            --danger-soft: #fee2e2;
            --nav-bg: rgba(255, 255, 255, 0.96);
            --shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        }
        [data-theme="dark"] {
            --bg: #0b0f17;
            --surface: #131926;
            --subtle: #1a2233;
            --border: #253046;
            --border-strong: #334155;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --primary: #0284c7;
            --primary-soft: rgba(2, 132, 199, 0.18);
            --primary-text: #7dd3fc;
            --ok: #16a34a;
            --ok-soft: rgba(22, 163, 74, 0.2);
            --warn: #f59e0b;
            --warn-soft: rgba(245, 158, 11, 0.18);
            --danger: #ef4444;
            --danger-soft: rgba(239, 68, 68, 0.2);
            --nav-bg: rgba(19, 25, 38, 0.96);
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.28);
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            line-height: 1.45;
            padding-bottom: calc(78px + env(safe-area-inset-bottom));
        }
        @media (min-width: 900px) {
            body { padding-bottom: 32px; }
        }
        a { color: inherit; text-decoration: none; }

        /* Sticky Top App Bar */
        header.topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }
        .topbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--text);
            color: var(--surface);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: -0.04em;
            flex-shrink: 0;
        }
        .brand-title { font-size: 15px; font-weight: 700; letter-spacing: -0.02em; }
        .brand-sub { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .top-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .icon-btn {
            height: 36px;
            min-width: 36px;
            padding: 0 10px;
            border-radius: 9px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            font-size: 12.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }
        .icon-btn:hover { background: var(--subtle); }
        .icon-btn svg { width: 16px; height: 16px; }
        .desktop-nav { display: none; gap: 6px; }
        @media (min-width: 900px) {
            .desktop-nav { display: inline-flex; }
            .mobile-only { display: none !important; }
        }
        .nav-pill {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
        }
        .nav-pill:hover { background: var(--subtle); color: var(--text); }

        /* Main Container */
        main.container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 16px 14px 20px;
            display: grid;
            gap: 16px;
        }
        @media (min-width: 640px) {
            main.container { padding: 20px 18px 28px; gap: 20px; }
        }

        /* Summary KPI Strip */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        @media (min-width: 760px) {
            .kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        }
        .kpi {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 13px 14px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .kpi-label { font-size: 11.5px; font-weight: 600; color: var(--muted); }
        .kpi-value { font-size: 19px; font-weight: 800; letter-spacing: -0.025em; font-variant-numeric: tabular-nums; }
        .kpi-sub { font-size: 11.5px; color: var(--muted); }
        .kpi.is-primary { background: var(--primary-soft); border-color: transparent; }
        .kpi.is-primary .kpi-label, .kpi.is-primary .kpi-value { color: var(--primary-text); }
        .kpi-dot { width: 8px; height: 8px; border-radius: 999px; flex-shrink: 0; }

        /* Search + Filter Toolbar */
        .section-head {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 12px;
        }
        @media (min-width: 720px) {
            .section-head {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }
        .section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -0.02em;
        }
        .count-pill {
            font-size: 11.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--subtle);
            border: 1px solid var(--border);
            color: var(--muted);
        }
        .controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .search-box {
            position: relative;
            flex: 1 1 200px;
            min-width: 190px;
        }
        .search-box svg {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: var(--muted);
            pointer-events: none;
        }
        .search-input {
            width: 100%;
            height: 38px;
            padding: 0 12px 0 34px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            font-size: 13.5px;
            font-family: inherit;
        }
        .search-input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 2px var(--primary-soft); }
        .chips { display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; }
        .chips::-webkit-scrollbar { display: none; }
        .chip {
            height: 34px;
            padding: 0 12px;
            border-radius: 999px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--muted);
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
        }
        .chip.is-active {
            background: var(--text);
            color: var(--surface);
            border-color: var(--text);
        }

        /* Responsive Card Grid (1 col mobile, 2 col tablet, 3 col desktop) */
        .cards-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }
        @media (min-width: 680px) {
            .cards-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1040px) {
            .cards-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        .item-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-left-width: 4px;
            border-radius: 12px;
            padding: 14px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .item-card.accent-danger { border-left-color: var(--danger); }
        .item-card.accent-warn { border-left-color: var(--warn); }
        .item-card.accent-ok { border-left-color: var(--ok); }
        .item-card.accent-primary { border-left-color: var(--primary); }

        .card-top { display: flex; align-items: flex-start; gap: 10px; }
        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--subtle);
            border: 1px solid var(--border);
            color: var(--text);
            font-size: 13px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .card-title-wrap { flex: 1 1 auto; min-width: 0; }
        .card-name { font-size: 14.5px; font-weight: 700; line-height: 1.25; }
        .card-code { font-size: 11.5px; color: var(--muted); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; margin-top: 2px; }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .badge-danger { background: var(--danger-soft); color: var(--danger); }
        .badge-warn { background: var(--warn-soft); color: var(--warn); }
        .badge-ok { background: var(--ok-soft); color: var(--ok); }
        .badge-primary { background: var(--primary-soft); color: var(--primary-text); }

        .card-meta {
            display: grid;
            gap: 4px;
            font-size: 12.5px;
            color: var(--muted);
        }
        .meta-line { display: flex; align-items: flex-start; gap: 6px; }
        .meta-line svg { width: 14px; height: 14px; flex-shrink: 0; margin-top: 2px; opacity: 0.78; }

        .amount-strip {
            background: var(--subtle);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 9px 11px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .amount-label { font-size: 11.5px; color: var(--muted); font-weight: 600; }
        .amount-value { font-size: 16px; font-weight: 800; color: var(--warn); font-variant-numeric: tabular-nums; }
        .amount-value.is-danger { color: var(--danger); }

        /* Touch-friendly Action Bar (40px height) */
        .action-row {
            margin-top: auto;
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            gap: 8px;
        }
        .btn {
            height: 40px;
            padding: 0 10px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
            border: 1px solid transparent;
        }
        .btn svg { width: 15px; height: 15px; flex-shrink: 0; }
        .btn-wa { background: var(--ok); color: #ffffff; }
        .btn-pay { background: var(--primary); color: #ffffff; }
        .btn-map { background: var(--subtle); color: var(--text); border-color: var(--border-strong); }
        .btn:active { transform: scale(0.98); }

        .empty-card {
            background: var(--surface);
            border: 1px dashed var(--border-strong);
            border-radius: 12px;
            padding: 28px 18px;
            text-align: center;
            color: var(--muted);
            font-size: 13.5px;
        }
        .empty-card strong { display: block; color: var(--text); margin-bottom: 4px; }

        /* Form pendaftaran lapangan (mobile-first) */
        .form-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            box-shadow: var(--shadow);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }
        @media (min-width: 680px) {
            .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .span-full { grid-column: 1 / -1; }
        }
        .field { display: flex; flex-direction: column; gap: 5px; }
        .field label { font-size: 12px; font-weight: 600; color: var(--text); }
        .field input,
        .field select,
        .field textarea {
            width: 100%;
            min-height: 42px;
            padding: 9px 12px;
            border-radius: 9px;
            border: 1px solid var(--border-strong);
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            font-family: inherit;
        }
        .field textarea { min-height: 76px; resize: vertical; }
        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px var(--primary-soft);
        }
        .gps-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .form-footer {
            margin-top: 14px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn-submit {
            flex: 1 1 200px;
            height: 44px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-gps {
            height: 44px;
            padding: 0 14px;
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            background: var(--subtle);
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .map-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 600;
            background: var(--subtle);
            border: 1px solid var(--border);
            color: var(--muted);
        }

        /* Bottom Mobile Nav */
        nav.bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 30;
            background: var(--nav-bg);
            border-top: 1px solid var(--border);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            padding: 8px 8px calc(8px + env(safe-area-inset-bottom));
        }
        nav.bottom-nav a {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 4px 6px;
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
            border-radius: 8px;
        }
        nav.bottom-nav a svg { width: 20px; height: 20px; }
        nav.bottom-nav a.is-active { color: var(--primary-text); }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <span class="mark" aria-hidden="true">TC</span>
                <div style="min-width: 0;">
                    <div class="brand-title">{{ $businessName }} · Lapangan</div>
                    <div class="brand-sub">{{ $user->name }} ({{ $roleLabel }}) · {{ now()->translatedFormat('d M Y') }}</div>
                </div>
            </div>

            <div class="top-actions">
                <nav class="desktop-nav" aria-label="Navigasi lapangan">
                    @if ($canSeeBilling)
                        <a class="nav-pill" href="#tagihan">Tagihan</a>
                    @endif
                    <a class="nav-pill" href="#daftar-baru">Pasang Baru</a>
                    @if ($canSeeTickets)
                        <a class="nav-pill" href="#tiket">Tiket</a>
                        <a class="nav-pill" href="#pasang">Pemasangan</a>
                    @endif
                </nav>
                <button type="button" class="icon-btn" id="themeToggle" title="Ganti tema terang/gelap" aria-label="Ganti tema">
                    <svg id="themeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                    </svg>
                </button>
                <a class="icon-btn" href="/admin">Admin</a>
            </div>
        </div>
    </header>

    <main class="container">
        {{-- Ringkasan KPI Lapangan --}}
        <section class="kpi-grid" aria-label="Ringkasan tugas hari ini">
            @if ($canSeeBilling)
                <div class="kpi is-primary">
                    <div class="kpi-top">
                        <span class="kpi-label">Total Tunggakan</span>
                    </div>
                    <div class="kpi-value">{{ \App\Support\Money::formatRupiah($totalDue) }}</div>
                    <div class="kpi-sub">{{ $unpaidCustomers->count() }} pelanggan belum lunas</div>
                </div>
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-label">Tunai Hari Ini</span>
                        <span class="kpi-dot" style="background: var(--ok);"></span>
                    </div>
                    <div class="kpi-value">{{ \App\Support\Money::formatRupiah($todayCashCollected) }}</div>
                    <div class="kpi-sub">{{ $todayCashCount }} pembayaran tercatat</div>
                </div>
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-label">Menunggak</span>
                        <span class="kpi-dot" style="background: var(--warn);"></span>
                    </div>
                    <div class="kpi-value">{{ $overdueCount }}</div>
                    <div class="kpi-sub">Melewati jatuh tempo</div>
                </div>
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-label">Isolir Aktif</span>
                        <span class="kpi-dot" style="background: var(--danger);"></span>
                    </div>
                    <div class="kpi-value">{{ $isolatedCount }}</div>
                    <div class="kpi-sub">Butuh penagihan segera</div>
                </div>
            @endif

            @if ($canSeeTickets && ! $canSeeBilling)
                <div class="kpi is-primary">
                    <span class="kpi-label">Tiket Aktif</span>
                    <div class="kpi-value">{{ $tickets->count() }}</div>
                    <div class="kpi-sub">Perlu penanganan</div>
                </div>
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-label">Prioritas Tinggi</span>
                        <span class="kpi-dot" style="background: var(--danger);"></span>
                    </div>
                    <div class="kpi-value">{{ $urgentTicketCount }}</div>
                    <div class="kpi-sub">Darurat &amp; Tinggi</div>
                </div>
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-label">Jadwal Pasang</span>
                        <span class="kpi-dot" style="background: var(--primary);"></span>
                    </div>
                    <div class="kpi-value">{{ $installs->count() }}</div>
                    <div class="kpi-sub">Total terjadwal</div>
                </div>
                <div class="kpi">
                    <div class="kpi-top">
                        <span class="kpi-label">Pasang Hari Ini</span>
                        <span class="kpi-dot" style="background: var(--ok);"></span>
                    </div>
                    <div class="kpi-value">{{ $todayInstallCount }}</div>
                    <div class="kpi-sub">{{ now()->translatedFormat('d M Y') }}</div>
                </div>
            @endif
        </section>

        {{-- Section 1: Tagihan Door-to-Door --}}
        @if ($canSeeBilling)
            <section id="tagihan">
                <div class="section-head">
                    <h2 class="section-title">
                        Tagihan Door-to-Door
                        <span class="count-pill" id="billingCount">{{ $unpaidCustomers->count() }}</span>
                    </h2>

                    @if ($unpaidCustomers->isNotEmpty())
                        <div class="controls">
                            <div class="search-box">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                <input type="search" id="billingSearch" class="search-input" placeholder="Cari nama, kode, alamat...">
                            </div>
                            <div class="chips" role="group" aria-label="Filter tagihan">
                                <button type="button" class="chip is-active" data-bill-filter="all">Semua</button>
                                <button type="button" class="chip" data-bill-filter="overdue">Menunggak</button>
                                <button type="button" class="chip" data-bill-filter="isolated">Isolir</button>
                            </div>
                        </div>
                    @endif
                </div>

                @if ($unpaidCustomers->isEmpty())
                    <div class="empty-card">
                        <strong>Semua tagihan sudah beres.</strong>
                        Tidak ada tagihan belum lunas pada wilayah tugas Anda saat ini.
                    </div>
                @else
                    <div class="cards-grid" id="billingGrid">
                        @foreach ($unpaidCustomers as $cust)
                            @php
                                $due = (int) $cust->invoices->sum(fn ($i) => $i->remaining_amount);
                                $isOverdue = $cust->invoices->contains(fn ($i) => $i->is_overdue);
                                $isIsolated = $cust->status === \App\Enums\CustomerStatus::Isolated;
                                $accent = $isIsolated ? 'accent-danger' : ($isOverdue ? 'accent-warn' : 'accent-primary');
                                $initials = collect(explode(' ', trim($cust->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                                $searchKey = mb_strtolower($cust->name.' '.$cust->code.' '.$cust->address.' '.($cust->area?->name ?? ''));
                            @endphp
                            <article class="item-card {{ $accent }}"
                                data-bill-card
                                data-search="{{ $searchKey }}"
                                data-overdue="{{ $isOverdue ? '1' : '0' }}"
                                data-isolated="{{ $isIsolated ? '1' : '0' }}">
                                <div class="card-top">
                                    <span class="avatar" aria-hidden="true">{{ $initials ?: 'P' }}</span>
                                    <div class="card-title-wrap">
                                        <div class="card-name">{{ $cust->name }}</div>
                                        <div class="card-code">{{ $cust->code }} · {{ $cust->package?->name ?? '-' }}</div>
                                    </div>
                                    @if ($isIsolated)
                                        <span class="badge badge-danger">Isolir</span>
                                    @elseif ($isOverdue)
                                        <span class="badge badge-warn">Menunggak</span>
                                    @else
                                        <span class="badge badge-primary">Belum Lunas</span>
                                    @endif
                                </div>

                                <div class="card-meta">
                                    <div class="meta-line">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span>{{ $cust->area?->name ?? '-' }} · {{ $cust->address }}</span>
                                    </div>
                                    <div class="meta-line">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                        <span>{{ $cust->invoices->count() }} tagihan terbuka · JT tgl {{ $cust->due_day }}</span>
                                        <span class="map-chip">{{ $cust->collector_id !== null ? 'Penugasan Langsung' : 'Wilayah' }}</span>
                                    </div>
                                </div>

                                <div class="amount-strip">
                                    <span class="amount-label">Total Tunggakan</span>
                                    <span class="amount-value {{ $isIsolated ? 'is-danger' : '' }}">{{ \App\Support\Money::formatRupiah($due) }}</span>
                                </div>

                                <div class="action-row">
                                    <a class="btn btn-wa" href="https://wa.me/{{ $cust->phone }}" target="_blank" rel="noopener">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        WhatsApp
                                    </a>
                                    @if ($cust->latitude && $cust->longitude)
                                        <a class="btn btn-map" href="https://maps.google.com/?q={{ $cust->latitude }},{{ $cust->longitude }}" target="_blank" rel="noopener">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            Peta
                                        </a>
                                    @endif
                                    <a class="btn btn-pay" href="/admin/payments/create?customer_id={{ $cust->id }}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                        Catat Bayar
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="empty-card" id="billingEmpty" hidden>
                        <strong>Tidak ada hasil pencarian.</strong>
                        Coba kata kunci atau filter lain.
                    </div>
                @endif
            </section>
        @endif

        {{-- Section 2: Tiket Gangguan Aktif --}}
        @if ($canSeeTickets)
            <section id="tiket">
                <div class="section-head">
                    <h2 class="section-title">
                        Tiket Gangguan Aktif
                        <span class="count-pill">{{ $tickets->count() }}</span>
                    </h2>
                    @if ($tickets->isNotEmpty())
                        <div class="controls">
                            <div class="chips" role="group" aria-label="Filter prioritas tiket">
                                <button type="button" class="chip is-active" data-ticket-filter="all">Semua</button>
                                <button type="button" class="chip" data-ticket-filter="urgent">Darurat &amp; Tinggi</button>
                            </div>
                        </div>
                    @endif
                </div>

                @if ($tickets->isEmpty())
                    <div class="empty-card">
                        <strong>Tidak ada tiket gangguan aktif.</strong>
                        Semua jaringan pelanggan sedang terpantau aman.
                    </div>
                @else
                    <div class="cards-grid" id="ticketGrid">
                        @foreach ($tickets as $t)
                            @php
                                $prio = $t->priority?->value ?? 'medium';
                                $isUrgent = in_array($prio, ['urgent', 'high'], true);
                                $accent = match ($prio) {
                                    'urgent' => 'accent-danger',
                                    'high' => 'accent-warn',
                                    default => 'accent-primary',
                                };
                                $badgeClass = match ($prio) {
                                    'urgent' => 'badge-danger',
                                    'high' => 'badge-warn',
                                    default => 'badge-primary',
                                };
                            @endphp
                            <article class="item-card {{ $accent }}" data-ticket-card data-urgent="{{ $isUrgent ? '1' : '0' }}">
                                <div class="card-top">
                                    <div class="card-title-wrap">
                                        <div class="card-name">{{ $t->customer?->name ?? '-' }}</div>
                                        <div class="card-code">{{ $t->code }} · {{ $t->category }}</div>
                                    </div>
                                    <span class="badge {{ $badgeClass }}">{{ $t->priority?->label() ?? 'Sedang' }}</span>
                                </div>

                                <div class="card-meta">
                                    <div>{{ $t->description }}</div>
                                    @if ($t->customer?->area?->name)
                                        <div class="meta-line">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            <span>{{ $t->customer->area->name }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="action-row">
                                    @if ($t->customer?->phone)
                                        <a class="btn btn-wa" href="https://wa.me/{{ $t->customer->phone }}" target="_blank" rel="noopener">WhatsApp</a>
                                    @endif
                                    <a class="btn btn-pay" href="/admin/tickets/{{ $t->id }}/edit">Tindak Lanjut</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Section 3: Jadwal Pemasangan Baru --}}
            <section id="pasang">
                <div class="section-head">
                    <h2 class="section-title">
                        Jadwal Pemasangan Baru
                        <span class="count-pill">{{ $installs->count() }}</span>
                    </h2>
                </div>

                @if ($installs->isEmpty())
                    <div class="empty-card">
                        <strong>Tidak ada jadwal pemasangan.</strong>
                        Jadwal pemasangan baru yang ditugaskan akan muncul di sini.
                    </div>
                @else
                    <div class="cards-grid">
                        @foreach ($installs as $lead)
                            <article class="item-card accent-ok">
                                <div class="card-top">
                                    <div class="card-title-wrap">
                                        <div class="card-name">{{ $lead->name }}</div>
                                        <div class="card-code">{{ $lead->package?->name ?? '-' }}</div>
                                    </div>
                                    <span class="badge badge-ok">{{ $lead->scheduled_at?->isToday() ? 'Hari Ini' : 'Terjadwal' }}</span>
                                </div>

                                <div class="card-meta">
                                    <div class="meta-line">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                        <span>{{ $lead->scheduled_at?->translatedFormat('d M Y, H:i') ?? 'Belum ditentukan' }}</span>
                                    </div>
                                    <div class="meta-line">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span>{{ $lead->area?->name ?? '-' }} · {{ $lead->address }}</span>
                                    </div>
                                </div>

                                <div class="action-row">
                                    <a class="btn btn-wa" href="https://wa.me/{{ $lead->phone }}" target="_blank" rel="noopener">WhatsApp</a>
                                    @if ($lead->latitude && $lead->longitude)
                                        <a class="btn btn-map" href="https://maps.google.com/?q={{ $lead->latitude }},{{ $lead->longitude }}" target="_blank" rel="noopener">Peta</a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Section: Form Bantu Daftar Pasang Baru (Kolektor / Petugas) --}}
        <section id="daftar-baru">
            <div class="section-head">
                <h2 class="section-title">
                    Daftar Pasang Baru
                    <span class="count-pill">Bantu Pelanggan</span>
                </h2>
            </div>

            <div class="form-card">
                <form method="POST" action="{{ route('field.pwa.register') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="lead_name">Nama Lengkap Calon Pelanggan</label>
                            <input id="lead_name" name="name" type="text" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required>
                        </div>
                        <div class="field">
                            <label for="lead_phone">Nomor WhatsApp Aktif</label>
                            <input id="lead_phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="081234567890" required>
                        </div>
                        <div class="field">
                            <label for="lead_area_id">Wilayah</label>
                            <select id="lead_area_id" name="area_id">
                                <option value="">-- Pilih wilayah --</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}" @selected(old('area_id', $defaultAreaId) == $area->id)>
                                        {{ $area->display_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="lead_package_id">Pilihan Paket</label>
                            <select id="lead_package_id" name="package_id">
                                <option value="">-- Pilih paket --</option>
                                @foreach ($packages as $pkg)
                                    <option value="{{ $pkg->id }}" @selected(old('package_id') == $pkg->id)>
                                        {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps · {{ \App\Support\Money::formatRupiah($pkg->price) }}/bln)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field span-full">
                            <label for="lead_address">Alamat Pemasangan Lengkap</label>
                            <textarea id="lead_address" name="address" placeholder="Nama jalan, nomor rumah, RT/RW, patokan..." required>{{ old('address') }}</textarea>
                        </div>
                        <div class="field">
                            <label>Koordinat GPS (opsional)</label>
                            <div class="gps-row">
                                <input id="lead_lat" name="latitude" type="text" value="{{ old('latitude') }}" placeholder="Latitude">
                                <input id="lead_lng" name="longitude" type="text" value="{{ old('longitude') }}" placeholder="Longitude">
                            </div>
                        </div>
                        <div class="field">
                            <label for="lead_notes">Catatan (opsional)</label>
                            <input id="lead_notes" name="notes" type="text" value="{{ old('notes') }}" placeholder="Patokan / waktu survei">
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="button" class="btn-gps" id="grabGpsBtn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            Ambil GPS
                        </button>
                        <button type="submit" class="btn-submit">Simpan Pendaftaran Pasang Baru</button>
                    </div>
                </form>
            </div>

            @if ($myLeads->isNotEmpty())
                <div style="margin-top: 16px;">
                    <div class="section-head">
                        <h3 class="section-title" style="font-size: 14.5px;">
                            Pendaftaran Saya
                            <span class="count-pill">{{ $myLeads->count() }}</span>
                        </h3>
                    </div>
                    <div class="cards-grid">
                        @foreach ($myLeads as $lead)
                            @php
                                $leadBadge = match ($lead->status) {
                                    'installed' => 'badge-ok',
                                    'scheduled' => 'badge-warn',
                                    'cancelled' => 'badge-danger',
                                    default => 'badge-primary',
                                };
                            @endphp
                            <article class="item-card {{ $lead->status === 'installed' ? 'accent-ok' : 'accent-primary' }}">
                                <div class="card-top">
                                    <div class="card-title-wrap">
                                        <div class="card-name">{{ $lead->name }}</div>
                                        <div class="card-code">{{ $lead->phone }} · {{ $lead->package?->name ?? 'Paket belum dipilih' }}</div>
                                    </div>
                                    <span class="badge {{ $leadBadge }}">{{ $lead->status_label }}</span>
                                </div>
                                <div class="card-meta">
                                    <div>{{ $lead->area?->name ?? '-' }} · {{ $lead->address }}</div>
                                    <div>Didaftarkan {{ $lead->created_at?->diffForHumans() }}</div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </main>

    {{-- Bottom Navigation khusus HP/Tablet --}}
    <nav class="bottom-nav mobile-only" aria-label="Navigasi bawah">
        @if ($canSeeBilling)
            <a href="#tagihan" class="is-active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                <span>Tagihan</span>
            </a>
        @endif
        <a href="#daftar-baru">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
            <span>Daftar</span>
        </a>
        @if ($canSeeTickets)
            <a href="#tiket" class="{{ ! $canSeeBilling ? 'is-active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>Tiket</span>
            </a>
            <a href="#pasang">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                <span>Pasang</span>
            </a>
        @endif
        <a href="/admin">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            <span>Admin</span>
        </a>
    </nav>

    <x-tc-toast />

    <script>
        (function () {
            const toggle = document.getElementById('themeToggle');
            if (toggle) {
                toggle.addEventListener('click', function () {
                    const current = document.documentElement.getAttribute('data-theme') || 'dark';
                    const next = current === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-theme', next);
                    try { localStorage.setItem('tc_pwa_theme', next); } catch (e) {}
                });
            }

            // Pencarian & filter tagihan instan (client-side)
            const billSearch = document.getElementById('billingSearch');
            const billChips = document.querySelectorAll('[data-bill-filter]');
            const billCards = document.querySelectorAll('[data-bill-card]');
            const billCount = document.getElementById('billingCount');
            const billEmpty = document.getElementById('billingEmpty');
            let billFilter = 'all';

            function applyBillingFilter() {
                const q = (billSearch ? billSearch.value : '').trim().toLowerCase();
                let visible = 0;
                billCards.forEach((card) => {
                    const hay = card.getAttribute('data-search') || '';
                    const isOverdue = card.getAttribute('data-overdue') === '1';
                    const isIsolated = card.getAttribute('data-isolated') === '1';
                    const matchQuery = !q || hay.includes(q);
                    const matchStatus = billFilter === 'all'
                        || (billFilter === 'overdue' && isOverdue)
                        || (billFilter === 'isolated' && isIsolated);
                    const show = matchQuery && matchStatus;
                    card.hidden = !show;
                    if (show) visible++;
                });
                if (billCount) billCount.textContent = String(visible);
                if (billEmpty) billEmpty.hidden = visible > 0 || billCards.length === 0;
            }

            if (billSearch) billSearch.addEventListener('input', applyBillingFilter);
            billChips.forEach((chip) => {
                chip.addEventListener('click', function () {
                    billFilter = this.getAttribute('data-bill-filter') || 'all';
                    billChips.forEach((c) => c.classList.toggle('is-active', c === this));
                    applyBillingFilter();
                });
            });

            // Filter prioritas tiket
            const ticketChips = document.querySelectorAll('[data-ticket-filter]');
            const ticketCards = document.querySelectorAll('[data-ticket-card]');
            ticketChips.forEach((chip) => {
                chip.addEventListener('click', function () {
                    const filter = this.getAttribute('data-ticket-filter') || 'all';
                    ticketChips.forEach((c) => c.classList.toggle('is-active', c === this));
                    ticketCards.forEach((card) => {
                        const isUrgent = card.getAttribute('data-urgent') === '1';
                        card.hidden = filter === 'urgent' && !isUrgent;
                    });
                });
            });

            const grabGpsBtn = document.getElementById('grabGpsBtn');
            if (grabGpsBtn) {
                grabGpsBtn.addEventListener('click', function () {
                    if (!navigator.geolocation) {
                        alert('Browser tidak mendukung GPS.');
                        return;
                    }
                    const oldText = grabGpsBtn.textContent;
                    grabGpsBtn.disabled = true;
                    navigator.geolocation.getCurrentPosition(function (pos) {
                        const lat = document.getElementById('lead_lat');
                        const lng = document.getElementById('lead_lng');
                        if (lat) lat.value = pos.coords.latitude.toFixed(7);
                        if (lng) lng.value = pos.coords.longitude.toFixed(7);
                        grabGpsBtn.disabled = false;
                    }, function () {
                        alert('Gagal membaca lokasi GPS. Pastikan izin lokasi aktif.');
                        grabGpsBtn.disabled = false;
                    }, { enableHighAccuracy: true, timeout: 10000 });
                });
            }

            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            }
        })();
    </script>
</body>
</html>
