<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0c2f34">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $businessName }}</title>
    <link rel="stylesheet" href="{{ asset('css/tantricell-select.css') }}?v=3">
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('tc_pwa_theme');
                const theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-theme', theme);
                const meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#0f1115' : '#0c2f34');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <style>
        :root,
        [data-theme="light"] {
            --bg: #f4f7f7;
            --surface: #ffffff;
            --tile: #edf5f4;
            --border: #dde7e7;
            --border-strong: #c5d6d6;
            --text: #0d2124;
            --muted: #5b7275;
            --navy: #0c2f34;
            --navy-deep: #071e22;
            --hero-bg: #0c2f34;
            --hero-border: transparent;
            --accent: #2dd4bf;
            --primary: #0f766e;
            --primary-soft: #e0f5f2;
            --ok: #15803d;
            --ok-soft: #dcfce7;
            --warn: #b45309;
            --warn-soft: #fef3c7;
            --danger: #b91c1c;
            --danger-soft: #fee2e2;
            --shadow-card: 0 2px 10px rgba(7, 30, 34, 0.045);
            --nav-bg: rgba(255, 255, 255, 0.98);
            --tcs-bg: #ffffff;
            --tcs-panel-bg: #ffffff;
            --tcs-border: #c5d6d6;
            --tcs-border-hover: #0f766e;
            --tcs-primary: #0f766e;
            --tcs-primary-soft: #e0f5f2;
            --tcs-primary-text: #0c2f34;
            --tcs-text: #0d2124;
            --tcs-text-muted: #5b7275;
            --tcs-hover: #edf5f4;
        }
        [data-theme="dark"] {
            /* Neutral deep charcoal surfaces - calm & readable, zero swampy green tint */
            --bg: #0f1115;
            --surface: #171a21;
            --tile: #20242d;
            --border: #2a303c;
            --border-strong: #3a4252;
            --text: #eef1f5;
            --muted: #98a2b3;
            /* Restrained brand Forest-Teal reserved for focal actions & accents */
            --navy: #0f766e;
            --navy-deep: #115e59;
            --hero-bg: #142228;
            --hero-border: #243b42;
            --accent: #2dd4bf;
            --primary: #2dd4bf;
            --primary-soft: rgba(45, 212, 191, 0.12);
            --ok: #4ade80;
            --ok-soft: rgba(74, 222, 128, 0.12);
            --warn: #fbbf24;
            --warn-soft: rgba(251, 191, 36, 0.12);
            --danger: #f87171;
            --danger-soft: rgba(248, 113, 113, 0.13);
            --shadow-card: 0 2px 10px rgba(0, 0, 0, 0.3);
            --nav-bg: rgba(20, 23, 30, 0.96);
            /* Custom dropdown matched to neutral charcoal surfaces */
            --tcs-bg: #13161c;
            --tcs-panel-bg: #1b1f27;
            --tcs-border: #343b49;
            --tcs-border-hover: #2dd4bf;
            --tcs-primary: #14b8a6;
            --tcs-primary-soft: rgba(45, 212, 191, 0.14);
            --tcs-primary-text: #99f6e4;
            --tcs-text: #eef1f5;
            --tcs-text-muted: #98a2b3;
            --tcs-hover: #262c38;
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body { margin: 0; padding: 0; overflow-x: hidden; max-width: 100%; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            line-height: 1.45;
            padding-bottom: calc(96px + env(safe-area-inset-bottom));
        }
        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; }

        .app-shell {
            width: 100%;
            max-width: 560px;
            margin: 0 auto;
            padding: 12px 16px 24px;
            display: grid;
            gap: 18px;
            min-width: 0;
        }
        .app-shell > * { min-width: 0; max-width: 100%; }
        @media (min-width: 780px) {
            .app-shell { max-width: 820px; padding: 18px 24px 32px; }
        }

        /* Top Search + Bell + Avatar Bar */
        .top-bar {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .top-search {
            flex: 1 1 auto;
            position: relative;
        }
        .top-search svg {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--muted);
            pointer-events: none;
        }
        .top-search input {
            width: 100%;
            height: 40px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            padding: 0 14px 0 38px;
            font-size: 13.5px;
            box-shadow: var(--shadow-card);
        }
        .top-search input:focus { outline: none; border-color: var(--primary); }
        .bell-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: var(--shadow-card);
        }
        .bell-btn svg { width: 18px; height: 18px; }
        .bell-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc2626;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--bg);
        }
        .avatar-btn {
            width: 40px;
            height: 40px;
            border-radius: 999px;
            border: 2px solid var(--surface);
            background: var(--navy);
            color: #ffffff;
            font-size: 13px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: var(--shadow-card);
            transition: transform 0.12s ease, border-color 0.15s ease;
        }
        .avatar-btn:active { transform: scale(0.95); }
        .avatar-btn[aria-expanded="true"] { border-color: var(--primary); }

        /* Profile Popover Menu (LMS structure, TantriCell Forest-Teal identity) */
        .profile-menu-wrap {
            position: relative;
            flex-shrink: 0;
        }
        .profile-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            width: 272px;
            max-width: calc(100vw - 24px);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 16px 36px rgba(7, 30, 34, 0.16), 0 2px 8px rgba(7, 30, 34, 0.06);
            overflow: hidden;
            z-index: 55;
            transform-origin: top right;
        }
        [data-theme="dark"] .profile-menu {
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.52), 0 2px 10px rgba(0, 0, 0, 0.35);
        }
        .pm-head {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 14px 14px 13px;
            background: var(--bg);
            border-bottom: 1px solid var(--border);
        }
        .pm-avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: var(--navy);
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pm-identity { min-width: 0; flex: 1 1 auto; }
        .pm-name {
            font-size: 14px;
            font-weight: 800;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }
        .pm-meta {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }
        .pm-body {
            padding: 6px;
            display: grid;
            gap: 2px;
        }
        .pm-item {
            width: 100%;
            min-height: 40px;
            padding: 9px 10px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            cursor: pointer;
            text-align: left;
            transition: background-color 0.12s ease;
        }
        .pm-item:hover { background: var(--tile); }
        .pm-item-left {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .pm-item-left svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
            color: var(--navy);
        }
        [data-theme="dark"] .avatar-btn,
        [data-theme="dark"] .pm-avatar {
            background: #20242d;
            border-color: #3a4252;
            color: #eef1f5;
        }
        [data-theme="dark"] .pm-item-left svg { color: #cbd5e1; }
        .pm-item-left svg.ic-sun { color: #d97706; }
        [data-theme="dark"] .pm-item-left svg.ic-sun { color: #fbbf24; }
        .pm-pill {
            padding: 3px 9px;
            border-radius: 7px;
            background: var(--bg);
            border: 1px solid var(--border);
            color: var(--muted);
            font-size: 11.5px;
            font-weight: 600;
            flex-shrink: 0;
        }
        .pm-divider {
            height: 1px;
            background: var(--border);
            margin: 4px 6px;
        }
        .pm-item.is-danger { color: var(--danger); }
        .pm-item.is-danger:hover { background: var(--danger-soft); }
        .pm-item.is-danger svg { color: var(--danger); }

        /* Views */
        .view { display: none; gap: 16px; min-width: 0; max-width: 100%; }
        .view.is-active { display: grid; }
        .view > * { min-width: 0; max-width: 100%; }

        /* Greeting Row */
        .greeting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .greeting-row h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.025em;
        }
        .role-pill {
            padding: 5px 12px;
            border-radius: 999px;
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            box-shadow: var(--shadow-card);
            white-space: nowrap;
        }

        /* Deep Navy Hero Summary Card */
        .hero-card {
            position: relative;
            background: var(--hero-bg);
            border: 1px solid var(--hero-border);
            color: #ffffff;
            border-radius: 22px;
            padding: 18px 20px 18px;
            overflow: hidden;
            box-shadow: 0 10px 26px -14px rgba(15, 36, 68, 0.55);
        }
        .hero-arc {
            position: absolute;
            right: -54px;
            top: -54px;
            width: 190px;
            height: 190px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .hero-arc::after {
            content: "";
            position: absolute;
            inset: 24px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.07);
        }
        .hero-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            position: relative;
            z-index: 1;
        }
        .hero-kicker {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.78);
        }
        .hero-kicker::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--accent);
        }
        .hero-detail-btn {
            padding: 5px 11px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .hero-main {
            margin: 12px 0 8px;
            display: flex;
            align-items: baseline;
            gap: 8px;
            position: relative;
            z-index: 1;
        }
        .hero-percent {
            font-size: 34px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .hero-percent-label {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.78);
            font-weight: 500;
        }
        .hero-bar {
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.16);
            overflow: hidden;
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }
        .hero-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--accent);
            transition: width 0.35s ease;
        }
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            position: relative;
            z-index: 1;
        }
        .hero-stat {
            padding: 2px 10px 0 0;
        }
        .hero-stat + .hero-stat {
            padding-left: 12px;
            border-left: 1px solid rgba(255, 255, 255, 0.16);
        }
        .hero-stat-val {
            font-size: 17px;
            font-weight: 800;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hero-stat-lbl {
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.74);
            margin-top: 2px;
        }

        /* 3x2 Quick Menu Grid */
        .quick-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px 10px;
            padding: 4px 0;
        }
        .quick-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
            background: transparent;
            border: none;
            color: var(--text);
            cursor: pointer;
            padding: 4px 2px;
            text-align: center;
        }
        .quick-tile {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: var(--surface);
            border: 1.5px solid var(--border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-card);
            transition: transform 0.12s ease, border-color 0.15s ease;
        }
        .quick-item:hover .quick-tile { border-color: var(--primary); }
        .quick-item:active .quick-tile { transform: scale(0.94); }
        .quick-tile svg { width: 23px; height: 23px; }
        .quick-lbl { font-size: 12.2px; font-weight: 600; color: var(--text); line-height: 1.2; }
        .ic-blue { color: #0f766e; background: #e6f6f4; border-color: #c2e7e2; }
        .ic-amber { color: #b45309; background: #fef6e6; border-color: #f4dfae; }
        .ic-green { color: #15803d; background: #eaf7ee; border-color: #c3e6ce; }
        .ic-red { color: #b91c1c; background: #fdeeee; border-color: #f5cccc; }
        .ic-indigo { color: #0369a1; background: #eaf4fb; border-color: #c4dfef; }
        .ic-navy { color: #0c2f34; background: #e8efef; border-color: #cad9d9; }
        [data-theme="dark"] .ic-blue { color: #5eead4; background: rgba(45, 212, 191, 0.1); border-color: rgba(45, 212, 191, 0.2); }
        [data-theme="dark"] .ic-amber { color: #fcd34d; background: rgba(251, 191, 36, 0.1); border-color: rgba(251, 191, 36, 0.2); }
        [data-theme="dark"] .ic-green { color: #86efac; background: rgba(74, 222, 128, 0.1); border-color: rgba(74, 222, 128, 0.2); }
        [data-theme="dark"] .ic-red { color: #fca5a5; background: rgba(248, 113, 113, 0.1); border-color: rgba(248, 113, 113, 0.2); }
        [data-theme="dark"] .ic-indigo { color: #7dd3fc; background: rgba(56, 189, 248, 0.1); border-color: rgba(56, 189, 248, 0.2); }
        [data-theme="dark"] .ic-navy { color: #cbd5e1; background: rgba(148, 163, 184, 0.1); border-color: rgba(148, 163, 184, 0.2); }

        /* Section headers */
        .sec-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .sec-head h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .sec-pill {
            padding: 5px 11px;
            border-radius: 999px;
            background: var(--primary-soft);
            color: var(--primary);
            border: none;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .back-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .back-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .back-row h2 { margin: 0; font-size: 18px; font-weight: 800; letter-spacing: -0.02em; }

        /* Filter chips */
        .chips { display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; }
        .chips::-webkit-scrollbar { display: none; }
        .chip {
            height: 34px;
            padding: 0 13px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--muted);
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
        }
        .chip.is-active {
            background: var(--navy);
            border-color: var(--navy);
            color: #ffffff;
        }

        /* Item Cards */
        .stack { display: grid; gap: 11px; min-width: 0; }
        .stack > * { min-width: 0; max-width: 100%; }
        @media (min-width: 760px) {
            .stack.grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 14px 15px;
            box-shadow: var(--shadow-card);
            display: grid;
            gap: 9px;
            min-width: 0;
            max-width: 100%;
        }
        .card > * { min-width: 0; max-width: 100%; }
        .card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .code-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            background: var(--tile);
            color: var(--navy);
        }
        [data-theme="dark"] .code-pill { color: #cbd5e1; }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .status-pill::before { content: ""; width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
        .st-warn { background: var(--warn-soft); color: var(--warn); }
        .st-danger { background: var(--danger-soft); color: var(--danger); }
        .st-ok { background: var(--ok-soft); color: var(--ok); }
        .st-info { background: var(--primary-soft); color: var(--primary); }
        .card-title { font-size: 15px; font-weight: 700; line-height: 1.25; }
        .card-sub { font-size: 12.5px; color: var(--muted); }
        .card-amount {
            font-size: 16px;
            font-weight: 800;
            color: var(--text);
            font-variant-numeric: tabular-nums;
        }
        .card-actions {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            gap: 8px;
            margin-top: 2px;
        }
        .btn {
            height: 38px;
            padding: 0 10px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            border: 1px solid transparent;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-wa { background: var(--ok); color: #ffffff; }
        .btn-pay { background: var(--navy); color: #ffffff; }
        .btn-soft { background: var(--tile); color: var(--text); border-color: var(--border); }
        .btn-danger { background: var(--danger-soft); color: var(--danger); border-color: transparent; }

        /* Forms (strictly overflow-safe on narrow mobile screens) */
        .field { display: grid; gap: 5px; min-width: 0; max-width: 100%; }
        .field label { font-size: 12px; font-weight: 600; color: var(--text); }
        .field input, .field select, .field textarea {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            min-height: 42px;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            font-family: inherit;
        }
        .field textarea { min-height: 78px; resize: vertical; }
        .field input:focus, .field select:focus, .field textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        .field-hint { font-size: 11.5px; color: var(--muted); line-height: 1.3; }
        .form-section-title {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--primary);
            padding-top: 6px;
            border-top: 1px solid var(--border);
        }
        .form-section-title.is-first { border-top: none; padding-top: 0; }
        .pkg-summary-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 11px;
            border-radius: 9px;
            background: var(--primary-soft);
            color: var(--navy);
            font-size: 12px;
            font-weight: 600;
        }
        [data-theme="dark"] .pkg-summary-strip { color: #99f6e4; }
        .form-grid { display: grid; gap: 12px; min-width: 0; max-width: 100%; grid-template-columns: minmax(0, 1fr); }
        .form-grid > * { min-width: 0; max-width: 100%; }
        @media (min-width: 680px) {
            .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .span-full { grid-column: 1 / -1; }
        }
        .gps-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8px; min-width: 0; }
        .gps-row > * { min-width: 0; max-width: 100%; }
        .gps-bar { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 2px; }
        .gps-status { font-size: 11.5px; color: var(--muted); min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .gps-status.is-ok { color: var(--ok); font-weight: 600; }
        .gps-status.is-err { color: var(--danger); font-weight: 600; }

        /* Setoran summary card & receipt row */
        .setoran-hero {
            background: var(--hero-bg);
            border: 1px solid var(--hero-border);
            color: #ffffff;
            border-radius: 18px;
            padding: 16px 18px;
            display: grid;
            gap: 13px;
            box-shadow: 0 8px 22px -12px rgba(7, 30, 34, 0.5);
        }
        .setoran-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .setoran-kicker {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.78);
        }
        .setoran-rate {
            padding: 3px 9px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            font-size: 11.5px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .setoran-split {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 12px;
        }
        .setoran-metric + .setoran-metric {
            padding-left: 12px;
            border-left: 1px solid rgba(255, 255, 255, 0.16);
        }
        .setoran-metric-lbl { font-size: 11.5px; color: rgba(255, 255, 255, 0.75); }
        .setoran-metric-val {
            font-size: 19px;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-top: 2px;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .setoran-metric-sub { font-size: 11px; color: rgba(255, 255, 255, 0.68); margin-top: 2px; }
        .btn-pdf-mini {
            height: 28px;
            padding: 0 9px;
            border-radius: 7px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        .btn-pdf-mini:hover { border-color: var(--primary); color: var(--primary); }

        /* Summary rows (Setoran / Profil) */
        .kv-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
            font-size: 13.5px;
        }
        .kv-row:last-child { border-bottom: none; }
        .kv-row .k { color: var(--muted); }
        .kv-row .v { font-weight: 700; text-align: right; }

        /* EWS Filter Row & Live Totals */
        .filter-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .filter-select {
            height: 38px;
            padding: 0 10px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
        }
        .live-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 2px 2px;
            font-size: 12px;
            color: var(--muted);
            font-variant-numeric: tabular-nums;
            border-top: 1px solid var(--border);
        }
        .live-summary strong { color: var(--text); font-weight: 700; }
        /* Custom dropdown tuning inside mobile field app (overflow-safe) */
        .tc-select {
            min-width: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
        }
        .tc-select-trigger {
            min-width: 0 !important;
            max-width: 100% !important;
            overflow: hidden !important;
        }
        .filter-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 8px;
            min-width: 0;
        }
        .filter-row .tc-select-trigger {
            min-height: 38px;
            padding: 0.42rem 0.72rem;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 600;
            border-color: var(--border-strong);
            box-shadow: none;
        }
        .tc-select-menu {
            max-width: calc(100vw - 24px);
            border-radius: 12px !important;
        }
        .field .tc-select-trigger {
            min-height: 42px;
            border-radius: 10px;
            background: var(--bg);
            box-shadow: none;
        }
        .btn-wa-outline {
            background: var(--surface);
            color: var(--ok);
            border: 1px solid var(--border-strong);
        }
        .btn-wa-outline:hover { background: var(--ok-soft); border-color: var(--ok); }
        [data-theme="dark"] .btn-wa-outline { background: transparent; border-color: rgba(74, 222, 128, 0.32); }
        [data-theme="dark"] .btn-pay:hover { background: var(--navy-deep); }
        [data-theme="dark"] .ews-strip { border-color: rgba(251, 191, 36, 0.28); }
        [data-theme="dark"] .ews-strip.is-critical { border-color: rgba(248, 113, 113, 0.28); }
        [data-theme="dark"] .pay-selected-card { border-color: rgba(45, 212, 191, 0.28); }
        [data-theme="dark"] .hero-card,
        [data-theme="dark"] .setoran-hero { box-shadow: none; }
        [data-theme="dark"] .chip.is-active { background: #0f766e; border-color: #14b8a6; color: #ffffff; }
        .bill-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-top: 9px;
            border-top: 1px solid var(--border);
        }
        .bill-actions-compact {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .bill-actions-compact .btn {
            height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            font-size: 12px;
        }
        .status-dot-text {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .status-dot-text::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
        }
        .status-dot-text.st-danger { background: transparent; color: var(--danger); }
        .status-dot-text.st-warn { background: transparent; color: var(--warn); }
        .status-dot-text.st-info { background: transparent; color: var(--primary); }
        .status-dot-text.st-ok { background: transparent; color: var(--ok); }
        .ews-strip {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 13px;
            border-radius: 14px;
            background: var(--surface);
            border: 1px solid rgba(180, 83, 9, 0.24);
            color: var(--text);
            cursor: pointer;
            text-align: left;
            box-shadow: var(--shadow-card);
            transition: border-color 0.14s ease, background-color 0.14s ease;
        }
        .ews-strip:hover { border-color: var(--warn); background: var(--warn-soft); }
        .ews-strip.is-critical { border-color: rgba(185, 28, 28, 0.26); }
        .ews-strip.is-critical:hover { border-color: var(--danger); background: var(--danger-soft); }
        .ews-left {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
            flex: 1 1 auto;
        }
        .ews-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--warn-soft);
            color: var(--warn);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ews-strip.is-critical .ews-icon {
            background: var(--danger-soft);
            color: var(--danger);
        }
        .ews-icon svg { width: 17px; height: 17px; }
        .ews-copy { min-width: 0; display: grid; gap: 1px; }
        .ews-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ews-sub {
            font-size: 11.5px;
            color: var(--muted);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-variant-numeric: tabular-nums;
        }
        .ews-cta {
            padding: 5px 10px;
            border-radius: 999px;
            background: var(--warn-soft);
            color: var(--warn);
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .ews-strip.is-critical .ews-cta {
            background: var(--danger-soft);
            color: var(--danger);
        }
        /* Embedded compact variant inside Desktop Quick Actions panel */
        .ews-inline {
            background: var(--bg);
            box-shadow: none;
            padding: 10px 11px;
            border-radius: 11px;
            margin-top: 2px;
        }
        .ews-mobile-only { display: flex; }
        @media (min-width: 1024px) {
            .ews-mobile-only { display: none !important; }
        }
        .notif-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 13px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--bg);
            cursor: pointer;
            text-align: left;
            width: 100%;
            color: var(--text);
        }
        .notif-item-title { font-size: 13.5px; font-weight: 700; }
        .notif-item-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }
        /* Clean hairline cards - subtle status dots instead of heavy thick left stripes */

        /* Empty box */
        .empty {
            background: var(--surface);
            border: 1px dashed var(--border-strong);
            border-radius: 16px;
            padding: 26px 16px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }
        .empty strong { display: block; color: var(--text); margin-bottom: 3px; font-size: 14px; }

        /* Fixed Bottom Navigation (4 tabs, matches reference screenshot) */
        nav.bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 30;
            background: var(--nav-bg);
            border-top: 1px solid var(--border);
            padding: 9px 10px calc(16px + env(safe-area-inset-bottom));
        }
        .bottom-nav-inner {
            max-width: 560px;
            margin: 0 auto;
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            gap: 4px;
        }
        .nav-tab {
            position: relative;
            background: transparent;
            border: none;
            color: var(--muted);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 6px 4px 2px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }
        .nav-tab::before {
            content: "";
            position: absolute;
            top: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 2.5px;
            border-radius: 999px;
            background: var(--primary);
            transition: width 0.18s ease;
        }
        .nav-tab.is-active::before {
            width: 28px;
        }
        .nav-icon-wrap {
            width: 36px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .nav-icon-wrap svg { width: 21px; height: 21px; }
        .nav-tab.is-active { color: var(--primary); }
        [data-theme="dark"] .nav-tab.is-active { color: var(--accent); }
        [data-theme="dark"] .nav-tab.is-active::before { background: var(--accent); }

        /* Slide-up Bottom Sheet Modal (keyboard-safe flex layout) */
        .sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(7, 30, 34, 0.48);
            z-index: 60;
            display: none;
            align-items: flex-end;
            justify-content: center;
        }
        .sheet-backdrop.is-open { display: flex; }
        .sheet {
            width: 100%;
            max-width: 520px;
            max-height: 88dvh;
            background: var(--surface);
            border-radius: 20px 20px 0 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.22);
        }
        @media (min-width: 640px) {
            .sheet-backdrop { align-items: center; padding: 16px; }
            .sheet { border-radius: 18px; max-height: 86dvh; }
        }
        .sheet-head-wrap {
            flex-shrink: 0;
            padding: 10px 18px 12px;
            border-bottom: 1px solid var(--border);
            display: grid;
            gap: 10px;
        }
        .sheet-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 14px 18px;
            display: grid;
            gap: 12px;
            align-content: start;
        }
        .sheet-foot {
            flex-shrink: 0;
            padding: 12px 18px calc(16px + env(safe-area-inset-bottom));
            border-top: 1px solid var(--border);
            background: var(--surface);
        }
        .sheet-form {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
        }
        .sheet-handle { width: 38px; height: 4px; border-radius: 999px; background: var(--border-strong); margin: 0 auto; }
        .sheet-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .sheet-head h3 { margin: 0; font-size: 15.5px; font-weight: 800; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sheet-close {
            width: 30px; height: 30px; border-radius: 999px; border: none; flex-shrink: 0;
            background: var(--tile); color: var(--text); font-size: 18px; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
        }
        /* Quick Cash Payment Bottom Sheet Enhancements */
        .pay-picker-list {
            max-height: 168px;
            overflow-y: auto;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg);
            display: grid;
        }
        .pay-picker-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border: none;
            border-bottom: 1px solid var(--border);
            background: transparent;
            color: var(--text);
            text-align: left;
            cursor: pointer;
            width: 100%;
        }
        .pay-picker-item:last-child { border-bottom: none; }
        .pay-picker-item:hover, .pay-picker-item.is-selected { background: var(--primary-soft); }
        .pay-picker-name { font-size: 13.5px; font-weight: 700; }
        .pay-picker-meta { font-size: 11.5px; color: var(--muted); }
        .pay-selected-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 10px;
            background: var(--primary-soft);
            border: 1px solid rgba(15, 118, 110, 0.25);
        }
        .pay-selected-name { font-size: 14px; font-weight: 800; color: var(--text); }
        .pay-selected-meta { font-size: 12px; color: var(--muted); margin-top: 2px; }
        .money-wrap { position: relative; }
        .money-prefix {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 13.5px;
            font-weight: 700;
            color: var(--muted);
            pointer-events: none;
        }
        .money-wrap input { padding-left: 38px !important; font-size: 16px !important; font-weight: 700 !important; font-variant-numeric: tabular-nums; }
        .quick-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px; }
        .mini-chip {
            padding: 6px 10px;
            border-radius: 999px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .mini-chip:hover { border-color: var(--primary); color: var(--primary); }
        .mini-chip.is-exact {
            background: var(--primary-soft);
            border-color: var(--primary);
            color: var(--primary);
        }
        .pay-preview {
            font-size: 12px;
            font-weight: 700;
            padding: 7px 10px;
            border-radius: 8px;
        }
        .pay-preview.is-paid { background: var(--ok-soft); color: var(--ok); }
        .pay-preview.is-partial { background: var(--warn-soft); color: var(--warn); }
        .pay-preview.is-credit { background: var(--primary-soft); color: var(--primary); }

        /* QRIS & Manual Transfer Channels (collector convenience, zero gateway) */
        .pay-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 4px;
            border-radius: 11px;
            background: var(--bg);
            border: 1px solid var(--border);
        }
        .pay-tab {
            height: 36px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: var(--muted);
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.14s ease, color 0.14s ease;
        }
        .pay-tab.is-active {
            background: var(--surface);
            color: var(--text);
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }
        [data-theme="dark"] .pay-tab.is-active {
            background: #0f766e;
            color: #ffffff;
            box-shadow: none;
        }
        .rekening-layout { display: grid; gap: 16px; min-width: 0; }
        @media (min-width: 1024px) {
            .rekening-layout {
                grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
                align-items: start;
            }
        }
        .qris-frame {
            background: #ffffff !important;
            border: 1px solid var(--border-strong);
            border-radius: 14px;
            padding: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            width: 100%;
            max-width: 260px;
        }
        .qris-frame img {
            width: 100%;
            height: auto;
            max-height: 280px;
            object-fit: contain;
            display: block;
        }
        .qris-meta { text-align: center; display: grid; gap: 2px; }
        .qris-merchant { font-size: 14px; font-weight: 800; color: var(--text); }
        .qris-nmid { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px; color: var(--muted); }
        .channel-card {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 13px;
            display: grid;
            gap: 6px;
        }
        .channel-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .channel-provider { font-size: 13.5px; font-weight: 800; color: var(--text); }
        .channel-badge {
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            background: var(--primary-soft);
            color: var(--primary);
        }
        .channel-badge.is-ewallet {
            background: var(--warn-soft);
            color: var(--warn);
        }
        .channel-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .channel-number {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 16px;
            font-weight: 800;
            color: var(--text);
            letter-spacing: 0.02em;
            word-break: break-all;
        }
        .channel-name { font-size: 12px; color: var(--muted); }
        .channel-copy-btn {
            height: 32px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--text);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .channel-copy-btn:hover { border-color: var(--primary); color: var(--primary); }
        .channel-copy-btn.is-copied {
            background: var(--ok-soft);
            border-color: var(--ok);
            color: var(--ok);
        }
        .sheet-due-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--primary-soft);
            border: 1px solid rgba(15, 118, 110, 0.22);
        }
        [data-theme="dark"] .sheet-due-banner { border-color: rgba(45, 212, 191, 0.28); }
        .sheet-due-lbl { font-size: 11.5px; color: var(--muted); font-weight: 600; }
        .sheet-due-val { font-size: 16px; font-weight: 800; color: var(--text); font-variant-numeric: tabular-nums; }
        .pay-transfer-note {
            font-size: 11.5px;
            color: var(--muted);
            line-height: 1.4;
            padding: 9px 11px;
            border-radius: 9px;
            background: var(--bg);
            border: 1px dashed var(--border-strong);
        }
        .back-row-spacer { flex: 1 1 auto; }
        [hidden] { display: none !important; }

        /* ==================================================================
           SEPARATE DESKTOP WORKSPACE (>= 1024px) vs MOBILE APP (< 1024px)
           Mobile keeps native bottom-nav + 3x2 tiles + bottom sheets.
           Desktop renders a full sidebar + fluid multi-column workspace.
           ================================================================== */
        .desktop-frame { display: block; min-width: 0; }
        .desktop-sidebar { display: none; }
        .desktop-only { display: none !important; }
        .desktop-date { display: none; }
        .home-top-grid { display: grid; gap: 18px; min-width: 0; }
        .setoran-top-grid { display: grid; gap: 16px; min-width: 0; }
        .tagihan-toolbar { display: grid; gap: 10px; min-width: 0; }
        .daftar-layout { display: grid; gap: 18px; min-width: 0; }
        .profil-layout { display: grid; gap: 14px; min-width: 0; }
        .profil-side { display: grid; gap: 12px; align-content: start; min-width: 0; }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 8px 14px;
            border-bottom: 1px solid var(--border);
        }
        .sidebar-mark {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--navy);
            color: var(--accent);
            font-size: 13px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            letter-spacing: -0.02em;
        }
        .sidebar-brand-name {
            font-size: 15px;
            font-weight: 800;
            color: var(--text);
            line-height: 1.2;
        }
        .sidebar-brand-sub {
            font-size: 11.5px;
            color: var(--muted);
            font-weight: 500;
        }
        .side-nav {
            display: grid;
            gap: 3px;
            align-content: start;
            flex: 1 1 auto;
            overflow-y: auto;
        }
        .side-nav-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted);
            padding: 10px 10px 4px;
        }
        .side-nav-item {
            width: 100%;
            min-height: 38px;
            padding: 8px 10px;
            border-radius: 10px;
            border: none;
            background: transparent;
            color: var(--muted);
            font-size: 13.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            text-align: left;
            transition: background-color 0.12s ease, color 0.12s ease;
        }
        .side-nav-item:hover {
            background: var(--tile);
            color: var(--text);
        }
        .side-nav-item.is-active {
            background: var(--primary-soft);
            color: var(--navy);
        }
        [data-theme="dark"] .side-nav-item.is-active {
            color: var(--accent);
        }
        .side-nav-left {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .side-nav-left svg { width: 18px; height: 18px; flex-shrink: 0; }
        .side-nav-badge {
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: var(--tile);
            color: var(--text);
            font-variant-numeric: tabular-nums;
        }
        .side-nav-badge.is-danger {
            background: var(--danger-soft);
            color: var(--danger);
        }
        .sidebar-foot {
            border-top: 1px solid var(--border);
            padding-top: 12px;
            display: grid;
            gap: 8px;
        }
        .sidebar-area-note {
            font-size: 11.5px;
            color: var(--muted);
            padding: 0 6px;
            line-height: 1.35;
        }

        /* Desktop Quick Actions Card (replaces mobile 3x2 icon grid on >=1024px) */
        .desktop-action-panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 16px 18px;
            box-shadow: var(--shadow-card);
            display: grid;
            gap: 10px;
            align-content: start;
        }
        .desktop-action-head {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .desktop-action-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .desk-action-btn {
            display: flex;
            align-items: center;
            gap: 9px;
            min-height: 44px;
            padding: 9px 11px;
            border-radius: 11px;
            border: 1px solid var(--border);
            background: var(--bg);
            color: var(--text);
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            text-align: left;
            transition: border-color 0.14s ease, background-color 0.14s ease;
        }
        .desk-action-btn:hover {
            border-color: var(--primary);
            background: var(--primary-soft);
        }
        .desk-action-btn svg {
            width: 17px;
            height: 17px;
            color: var(--primary);
            flex-shrink: 0;
        }
        .desk-action-btn.is-primary {
            background: var(--navy);
            border-color: var(--navy);
            color: #ffffff;
            grid-column: 1 / -1;
            justify-content: center;
        }
        .desk-action-btn.is-primary svg { color: var(--accent); }
        .desk-action-btn.is-primary:hover { background: var(--navy-deep); border-color: var(--navy-deep); }

        @media (min-width: 1024px) {
            body { padding-bottom: 0; }
            .desktop-frame {
                display: grid;
                grid-template-columns: 248px minmax(0, 1fr);
                min-height: 100vh;
            }
            .desktop-sidebar {
                display: flex;
                flex-direction: column;
                position: sticky;
                top: 0;
                height: 100vh;
                background: var(--surface);
                border-right: 1px solid var(--border);
                padding: 16px 12px 14px;
                gap: 14px;
            }
            .app-shell {
                max-width: 1360px;
                width: 100%;
                margin: 0 auto;
                padding: 18px 28px 40px;
                gap: 20px;
                align-content: start;
            }
            .top-bar {
                padding-bottom: 14px;
                border-bottom: 1px solid var(--border);
            }
            .top-search { max-width: 420px; margin-right: auto; }
            .top-search input { box-shadow: none; background: var(--surface); }
            .bell-btn, .avatar-btn { box-shadow: none; }
            .desktop-date {
                display: inline-block;
                font-size: 12.5px;
                font-weight: 500;
                color: var(--muted);
                white-space: nowrap;
                margin-right: 4px;
            }
            nav.bottom-nav { display: none !important; }
            .quick-grid { display: none !important; }
            .desktop-only { display: grid !important; }
            .back-btn { display: none; }
            .back-row h2 { font-size: 21px; }
            .greeting-row h1 { font-size: 24px; }
            .home-top-grid {
                grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
                align-items: stretch;
            }
            .hero-card {
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 22px 24px;
            }
            .hero-percent { font-size: 38px; }
            .setoran-top-grid {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                align-items: stretch;
            }
            .setoran-hero {
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 20px 22px;
            }
            .tagihan-toolbar {
                grid-template-columns: minmax(0, 1fr) auto;
                align-items: center;
                gap: 14px;
            }
            .tagihan-toolbar .filter-row {
                min-width: 340px;
            }
            .daftar-layout {
                grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.85fr);
                align-items: start;
            }
            .profil-layout {
                grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
                align-items: start;
            }
            .stack.grid-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }
            .sheet-backdrop { align-items: center; padding: 24px; }
            .sheet-handle { display: none; }
            .sheet {
                border-radius: 16px;
                max-width: 480px;
                max-height: 86dvh;
                box-shadow: 0 24px 60px rgba(7, 30, 34, 0.24);
            }
            .sheet-head-wrap { padding: 16px 20px 14px; }
            .sheet-body { padding: 16px 20px; }
            .sheet-foot { padding: 14px 20px 18px; }
        }

        @media (min-width: 1400px) {
            .stack.grid-2 {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="desktop-frame">
        {{-- Desktop Left Sidebar (hidden on mobile < 1024px) --}}
        <aside class="desktop-sidebar" aria-label="Menu utama desktop">
            <div class="sidebar-brand">
                <span class="sidebar-mark" aria-hidden="true">TC</span>
                <div style="min-width: 0;">
                    <div class="sidebar-brand-name">{{ $businessName }}</div>
                    <div class="sidebar-brand-sub">{{ $roleLabel }}</div>
                </div>
            </div>

            <nav class="side-nav" aria-label="Navigasi samping">
                <div class="side-nav-label">Menu Utama</div>
                <button type="button" class="side-nav-item is-active" data-go="beranda">
                    <span class="side-nav-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        <span>Beranda</span>
                    </span>
                </button>

                @if ($canSeeBilling)
                    <div class="side-nav-label">Penagihan</div>
                    <button type="button" class="side-nav-item" data-go="tagihan">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                            <span>Tagihan &amp; EWS</span>
                        </span>
                        @if ($unpaidTotalCount > 0)
                            <span class="side-nav-badge {{ $ewsCounts['critical'] > 0 ? 'is-danger' : '' }}">{{ $unpaidTotalCount }}</span>
                        @endif
                    </button>
                    <button type="button" class="side-nav-item" data-go="setoran">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                            <span>Setoran</span>
                        </span>
                    </button>
                    <button type="button" class="side-nav-item" data-go="pelanggan">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>Pelanggan</span>
                        </span>
                        <span class="side-nav-badge">{{ $customerCounts['all'] }}</span>
                    </button>
                    <button type="button" class="side-nav-item" data-go="rute">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Rute Peta</span>
                        </span>
                    </button>
                    <button type="button" class="side-nav-item" data-go="rekening">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/></svg>
                            <span>QRIS &amp; Rekening</span>
                        </span>
                    </button>
                @endif

                @if ($canSeeTickets)
                    <div class="side-nav-label">Teknis</div>
                    <button type="button" class="side-nav-item" data-go="tiket">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <span>Tiket Gangguan</span>
                        </span>
                        @if ($tickets->count() > 0)
                            <span class="side-nav-badge {{ $urgentTicketCount > 0 ? 'is-danger' : '' }}">{{ $tickets->count() }}</span>
                        @endif
                    </button>
                    <button type="button" class="side-nav-item" data-go="pasang">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            <span>Jadwal Pasang</span>
                        </span>
                    </button>
                    <button type="button" class="side-nav-item" data-go="riwayat">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span>Riwayat Kerja</span>
                        </span>
                    </button>
                @endif

                <div class="side-nav-label">Lainnya</div>
                <button type="button" class="side-nav-item" data-go="daftar">
                    <span class="side-nav-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                        <span>Pasang Baru</span>
                    </span>
                </button>
                <button type="button" class="side-nav-item" data-go="profil">
                    <span class="side-nav-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                        <span>Profil Saya</span>
                    </span>
                </button>

                @if ($isAdminOrOwner)
                    <a href="/admin" class="side-nav-item">
                        <span class="side-nav-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            <span>Panel Desktop Admin</span>
                        </span>
                    </a>
                @endif
            </nav>

            <div class="sidebar-foot">
                @if ($canSeeBilling)
                    <button type="button" class="btn btn-pay" style="height: 40px; width: 100%;" data-open-pay-empty>
                        Catat Bayar Tunai
                    </button>
                @endif
                <div class="sidebar-area-note">
                    Wilayah: {{ $assignedAreas->isNotEmpty() ? $assignedAreas->pluck('name')->implode(', ') : 'Sesuai penugasan' }}
                </div>
            </div>
        </aside>

        <div class="app-shell">
        {{-- Top Search + Notification + Avatar --}}
        <header class="top-bar">
            <div class="top-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" id="globalSearch" data-default-view="{{ $canSeeBilling ? 'tagihan' : 'tiket' }}" placeholder="Cari pelanggan, alamat, tiket...">
            </div>
            <span class="desktop-date">{{ now()->translatedFormat('l, d M Y') }}</span>
            <button type="button" class="bell-btn" id="openNotifBtn" aria-label="Notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                @if ($notifCount > 0)
                    <span class="bell-badge">{{ $notifCount > 99 ? '99+' : $notifCount }}</span>
                @endif
            </button>
            <div class="profile-menu-wrap" id="profileMenuWrap">
                <button type="button" class="avatar-btn" id="profileMenuBtn" aria-label="Menu profil" aria-haspopup="menu" aria-expanded="false" aria-controls="profileMenu">{{ $initials }}</button>
                <div class="profile-menu" id="profileMenu" role="menu" hidden>
                    <div class="pm-head">
                        <span class="pm-avatar" aria-hidden="true">{{ $initials }}</span>
                        <div class="pm-identity">
                            <div class="pm-name">{{ $user->name }}</div>
                            <div class="pm-meta">{{ $user->email }} · {{ $roleLabel }}</div>
                        </div>
                    </div>
                    <div class="pm-body">
                        <button type="button" class="pm-item" role="menuitem" data-go="profil" data-close-profile-menu>
                            <span class="pm-item-left">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                                <span>Profil Saya &amp; Keamanan Akun</span>
                            </span>
                        </button>
                        <button type="button" class="pm-item" role="menuitem" id="profileThemeToggle">
                            <span class="pm-item-left">
                                <svg class="ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                                <span>Tema Tampilan</span>
                            </span>
                            <span class="pm-pill" id="profileThemePill">Terang</span>
                        </button>
                        @if ($isAdminOrOwner)
                            <a href="/admin" class="pm-item" role="menuitem">
                                <span class="pm-item-left">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                                    <span>Panel Desktop Admin</span>
                                </span>
                            </a>
                        @endif
                        <div class="pm-divider" role="separator"></div>
                        <form method="POST" action="{{ route('field.pwa.logout') }}" style="margin: 0;">
                            @csrf
                            <button type="submit" class="pm-item is-danger" role="menuitem">
                                <span class="pm-item-left">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                    <span>Keluar Akun</span>
                                </span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- ==================== VIEW: BERANDA ==================== --}}
        @php
            $ewsTotalCount = $ewsCounts['critical'] + $ewsCounts['warning'] + $ewsCounts['today'] + $ewsCounts['soon'];
            $ewsIsCritical = $ewsCounts['critical'] > 0;
            $ewsUrgentAmount = 0;
            $ewsParts = [];
            if ($ewsCounts['critical'] > 0) {
                $ewsParts[] = $ewsCounts['critical'].' kritis/isolir';
            }
            if ($ewsCounts['warning'] > 0) {
                $ewsParts[] = $ewsCounts['warning'].' menunggak';
            }
            if ($ewsCounts['today'] > 0) {
                $ewsParts[] = $ewsCounts['today'].' JT hari ini';
            }
            if ($ewsCounts['soon'] > 0 && count($ewsParts) < 2) {
                $ewsParts[] = $ewsCounts['soon'].' segera JT (H-3)';
            }
            $ewsHeadline = implode(' · ', array_slice($ewsParts, 0, 2));
            foreach ($billingItems as $bi) {
                if (in_array($bi['ews_level'], ['critical', 'warning', 'today', 'soon'], true)) {
                    $ewsUrgentAmount += (int) $bi['due_amount'];
                }
            }
            $ewsSubtitle = $ewsIsCritical
                ? 'Tunggakan '.\App\Support\Money::formatRupiah($ewsUrgentAmount).' · melewati tenggang '.$graceDays.' hr'
                : 'Total '.\App\Support\Money::formatRupiah($ewsUrgentAmount).' · perlu tindak lanjut';
        @endphp
        <section class="view is-active" data-view="beranda">
            <div class="greeting-row">
                <h1>Halo, {{ $firstName }}</h1>
                <span class="role-pill">{{ $roleLabel }}</span>
            </div>

            {{-- Hero Summary + Desktop Quick Actions Panel --}}
            <div class="home-top-grid">
            @if ($canSeeBilling)
                <div class="hero-card">
                    <div class="hero-arc" aria-hidden="true"></div>
                    <div class="hero-top">
                        <span class="hero-kicker">Ringkasan Penagihan</span>
                        <button type="button" class="hero-detail-btn" data-go="setoran">Detail &rsaquo;</button>
                    </div>
                    <div class="hero-main">
                        <span class="hero-percent">{{ $collectionPercent }}%</span>
                        <span class="hero-percent-label">Terkumpul bulan ini</span>
                    </div>
                    <div class="hero-bar">
                        <div class="hero-bar-fill" @style(["width: {$collectionPercent}%"])></div>
                    </div>
                    <div class="hero-stats">
                        <div class="hero-stat">
                            <div class="hero-stat-val">{{ $customerCounts['all'] }}</div>
                            <div class="hero-stat-lbl">Pelanggan</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat-val">{{ $overdueCount }}</div>
                            <div class="hero-stat-lbl">Menunggak</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat-val">{{ $todayCashCount }}</div>
                            <div class="hero-stat-lbl">Bayar Hari Ini</div>
                        </div>
                    </div>
                </div>
            @else
                <div class="hero-card">
                    <div class="hero-arc" aria-hidden="true"></div>
                    <div class="hero-top">
                        <span class="hero-kicker">Ringkasan Lapangan</span>
                        <button type="button" class="hero-detail-btn" data-go="tiket">Detail &rsaquo;</button>
                    </div>
                    <div class="hero-main">
                        <span class="hero-percent">{{ $ticketProgressPercent }}%</span>
                        <span class="hero-percent-label">Tiket selesai bulan ini</span>
                    </div>
                    <div class="hero-bar">
                        <div class="hero-bar-fill" @style(["width: {$ticketProgressPercent}%"])></div>
                    </div>
                    <div class="hero-stats">
                        <div class="hero-stat">
                            <div class="hero-stat-val">{{ $tickets->count() }}</div>
                            <div class="hero-stat-lbl">Tiket Aktif</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat-val">{{ $urgentTicketCount }}</div>
                            <div class="hero-stat-lbl">Darurat/Tinggi</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat-val">{{ $installs->count() }}</div>
                            <div class="hero-stat-lbl">Jadwal Pasang</div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Desktop-only Quick Actions Panel (mobile shows 3x2 grid below instead) --}}
            <div class="desktop-action-panel desktop-only">
                <div class="desktop-action-head">Aksi Cepat</div>
                @if ($canSeeBilling)
                    <div class="desktop-action-list">
                        <button type="button" class="desk-action-btn is-primary" data-open-pay-empty>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                            <span>Catat Pembayaran Tunai</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="tagihan">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8"/></svg>
                            <span>Tagihan &amp; EWS</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="setoran">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                            <span>Ringkasan Setoran</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="daftar">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                            <span>Pasang Baru</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="rute">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Rute Peta</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="rekening" style="grid-column: 1 / -1;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM18 18h3v3h-3z"/></svg>
                            <span>QRIS &amp; Rekening Transfer</span>
                        </button>
                    </div>
                    @if ($ewsTotalCount > 0)
                        <button type="button" class="ews-strip ews-inline {{ $ewsIsCritical ? 'is-critical' : '' }}" data-open-ews-banner data-ews-target="{{ $ewsCounts['critical'] > 0 ? 'critical' : ($ewsCounts['warning'] > 0 ? 'warning' : ($ewsCounts['today'] > 0 ? 'today' : 'soon')) }}">
                            <span class="ews-left">
                                <span class="ews-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4M12 17h.01"/></svg>
                                </span>
                                <span class="ews-copy">
                                    <span class="ews-title">{{ $ewsHeadline }}</span>
                                    <span class="ews-sub">{{ $ewsSubtitle }}</span>
                                </span>
                            </span>
                            <span class="ews-cta">Tinjau &rsaquo;</span>
                        </button>
                    @endif
                @else
                    <div class="desktop-action-list">
                        <button type="button" class="desk-action-btn is-primary" data-go="tiket">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <span>Lihat Tiket Gangguan</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="pasang">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            <span>Jadwal Pasang</span>
                        </button>
                        <button type="button" class="desk-action-btn" data-go="daftar">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                            <span>Pasang Baru</span>
                        </button>
                        <a href="/admin/network-map" class="desk-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Peta ODP</span>
                        </a>
                        <a href="/admin/devices" class="desk-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 12h.01M10 12h.01"/></svg>
                            <span>Perangkat</span>
                        </a>
                    </div>
                @endif
            </div>
            </div>

            {{-- 3x2 Quick Action Grid --}}
            <div class="quick-grid">
                @if ($canSeeBilling)
                    <button type="button" class="quick-item" data-go="tagihan">
                        <span class="quick-tile ic-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                        </span>
                        <span class="quick-lbl">Tagihan</span>
                    </button>
                    <button type="button" class="quick-item" id="quickPayTile">
                        <span class="quick-tile ic-green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        </span>
                        <span class="quick-lbl">Catat Bayar</span>
                    </button>
                    <button type="button" class="quick-item" data-go="daftar">
                        <span class="quick-tile ic-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                        </span>
                        <span class="quick-lbl">Pasang Baru</span>
                    </button>
                    <button type="button" class="quick-item" data-go="setoran">
                        <span class="quick-tile ic-indigo">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                        </span>
                        <span class="quick-lbl">Setoran</span>
                    </button>
                    <button type="button" class="quick-item" data-go="pelanggan">
                        <span class="quick-tile ic-navy">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <span class="quick-lbl">Pelanggan</span>
                    </button>
                    @if ($isAdminOrOwner)
                        <a href="/admin" class="quick-item">
                            <span class="quick-tile ic-red">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            </span>
                            <span class="quick-lbl">Panel Admin</span>
                        </a>
                    @else
                        <button type="button" class="quick-item" data-go="rute">
                            <span class="quick-tile ic-red">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <span class="quick-lbl">Rute Peta</span>
                        </button>
                    @endif
                @else
                    <button type="button" class="quick-item" data-go="tiket">
                        <span class="quick-tile ic-red">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        </span>
                        <span class="quick-lbl">Tiket</span>
                    </button>
                    <button type="button" class="quick-item" data-go="pasang">
                        <span class="quick-tile ic-green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </span>
                        <span class="quick-lbl">Jadwal Pasang</span>
                    </button>
                    <button type="button" class="quick-item" data-go="daftar">
                        <span class="quick-tile ic-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                        </span>
                        <span class="quick-lbl">Pasang Baru</span>
                    </button>
                    <a href="/admin/network-map" class="quick-item">
                        <span class="quick-tile ic-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <span class="quick-lbl">Peta ODP</span>
                    </a>
                    <a href="/admin/devices" class="quick-item">
                        <span class="quick-tile ic-indigo">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 12h.01M10 12h.01"/></svg>
                        </span>
                        <span class="quick-lbl">Perangkat</span>
                    </a>
                    <button type="button" class="quick-item" data-go="riwayat">
                        <span class="quick-tile ic-navy">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <span class="quick-lbl">Riwayat</span>
                    </button>
                @endif
            </div>

            {{-- EWS Alert Card (mobile only - desktop embeds it inside Aksi Cepat panel) --}}
            @if ($canSeeBilling && $ewsTotalCount > 0)
                <button type="button" class="ews-strip ews-mobile-only {{ $ewsIsCritical ? 'is-critical' : '' }}" id="homeEwsBanner" data-open-ews-banner data-ews-target="{{ $ewsCounts['critical'] > 0 ? 'critical' : ($ewsCounts['warning'] > 0 ? 'warning' : ($ewsCounts['today'] > 0 ? 'today' : 'soon')) }}">
                    <span class="ews-left">
                        <span class="ews-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4M12 17h.01"/></svg>
                        </span>
                        <span class="ews-copy">
                            <span class="ews-title">{{ $ewsHeadline }}</span>
                            <span class="ews-sub">{{ $ewsSubtitle }}</span>
                        </span>
                    </span>
                    <span class="ews-cta">Tinjau &rsaquo;</span>
                </button>
            @endif

            {{-- Sorotan Prioritas --}}
            @if ($canSeeBilling)
                <div class="sec-head">
                    <h2>Sorotan Prioritas</h2>
                    <button type="button" class="sec-pill" data-go="tagihan">Semua ({{ $unpaidTotalCount }}) &rsaquo;</button>
                </div>
                <div class="stack grid-2">
                    @forelse ($highlightItems as $item)
                        @php $cust = $item['customer']; @endphp
                        <article class="card">
                            <div class="card-top">
                                <span class="card-sub" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px;">{{ $cust->code }} · Tgl {{ $item['due_day'] }}</span>
                                <span class="status-dot-text {{ $item['ews_pill_class'] }}">{{ $item['ews_label'] }}</span>
                            </div>
                            <div>
                                <div class="card-title">{{ $cust->name }}</div>
                                <div class="card-sub">{{ $cust->area?->name ?? '-' }} · {{ $cust->address }}</div>
                            </div>
                            <div class="bill-foot">
                                <span class="card-amount">{{ \App\Support\Money::formatRupiah($item['due_amount']) }}</span>
                                <div class="bill-actions-compact">
                                    <a class="btn btn-wa-outline" href="{{ $item['wa_url'] }}" target="_blank" rel="noopener">WA</a>
                                    <button type="button" class="btn btn-pay"
                                        data-pay-btn
                                        data-customer-id="{{ $cust->id }}"
                                        data-customer-name="{{ $cust->name }}"
                                        data-amount="{{ $item['due_amount'] }}">
                                        Bayar
                                    </button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty">
                            <strong>Semua tagihan lunas.</strong>
                            Tidak ada tunggakan aktif pada pelanggan Anda saat ini.
                        </div>
                    @endforelse
                </div>
            @else
                <div class="sec-head">
                    <h2>Sorotan Tiket</h2>
                    <button type="button" class="sec-pill" data-go="tiket">Semua ({{ $tickets->count() }}) &rsaquo;</button>
                </div>
                <div class="stack grid-2">
                    @forelse ($tickets->take(3) as $t)
                        @php
                            $prio = $t->priority?->value ?? 'medium';
                            $ticketTitle = $t->customer?->name ?? ($t->odp ? $t->odp->code.' · '.$t->odp->name : ($t->router?->name ?? $t->category));
                        @endphp
                        <article class="card">
                            <div class="card-top">
                                <span class="code-pill">{{ $t->code }}@if ($t->source === 'auto_monitoring') · Otomatis @endif</span>
                                <span class="status-pill {{ in_array($prio, ['urgent', 'high'], true) ? 'st-danger' : 'st-info' }}">
                                    {{ $t->priority?->label() ?? 'Sedang' }}
                                </span>
                            </div>
                            <div>
                                <div class="card-title">{{ $ticketTitle }}</div>
                                <div class="card-sub">{{ $t->category }} - {{ $t->description }}</div>
                            </div>
                            <div class="card-actions">
                                @if ($t->customer?->phone)
                                    <a class="btn btn-wa" href="https://wa.me/{{ $t->customer->phone }}" target="_blank" rel="noopener">WhatsApp</a>
                                @endif
                                <a class="btn btn-pay" href="/admin/tickets/{{ $t->id }}/edit">Tindak Lanjut</a>
                            </div>
                        </article>
                    @empty
                        <div class="empty">
                            <strong>Tidak ada tiket gangguan.</strong>
                            Semua layanan terpantau normal.
                        </div>
                    @endforelse
                </div>
            @endif
        </section>

        {{-- ==================== VIEW: TAGIHAN ==================== --}}
        @if ($canSeeBilling)
            <section class="view" data-view="tagihan">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>Tagihan &amp; EWS</h2>
                    <span class="back-row-spacer"></span>
                    <button type="button" class="sec-pill" data-go="rekening">QRIS &amp; Rek</button>
                </div>

                <div class="tagihan-toolbar">
                    <form method="GET" action="{{ route('field.pwa') }}#tagihan" style="display:flex;gap:8px;margin-bottom:8px;">
                        <input type="hidden" name="bill_ews" value="{{ $billEws }}">
                        <input type="hidden" name="bill_due_day" value="{{ $billDueDay }}">
                        <input type="hidden" name="bill_sort" value="{{ $billSort }}">
                        <input type="search" name="bill_q" value="{{ $billQuery }}" placeholder="Cari nama, kode, alamat, area di server..." class="filter-select" style="flex:1;min-width:0;" aria-label="Cari tagihan di server">
                        <button type="submit" class="sec-pill" style="white-space:nowrap;">Cari</button>
                        @if ($billQuery !== '' || $billEws !== 'all' || $billDueDay !== '')
                            <a href="{{ route('field.pwa') }}#tagihan" class="sec-pill" style="white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center;">Reset</a>
                        @endif
                    </form>

                    <div class="chips" role="group" aria-label="Filter EWS">
                        <a class="chip {{ $billEws === 'all' ? 'is-active' : '' }}" data-ews-filter="all" href="{{ route('field.pwa', ['bill_q' => $billQuery, 'bill_ews' => 'all', 'bill_due_day' => $billDueDay, 'bill_sort' => $billSort]) }}#tagihan" style="text-decoration:none;">Semua ({{ $unpaidTotalCount }})</a>
                        <a class="chip {{ $billEws === 'critical' ? 'is-active' : '' }}" data-ews-filter="critical" href="{{ route('field.pwa', ['bill_q' => $billQuery, 'bill_ews' => 'critical', 'bill_due_day' => $billDueDay, 'bill_sort' => $billSort]) }}#tagihan" style="text-decoration:none;">Kritis ({{ $ewsCounts['critical'] }})</a>
                        <a class="chip {{ $billEws === 'warning' ? 'is-active' : '' }}" data-ews-filter="warning" href="{{ route('field.pwa', ['bill_q' => $billQuery, 'bill_ews' => 'warning', 'bill_due_day' => $billDueDay, 'bill_sort' => $billSort]) }}#tagihan" style="text-decoration:none;">Telat ({{ $ewsCounts['warning'] }})</a>
                        <a class="chip {{ $billEws === 'today' ? 'is-active' : '' }}" data-ews-filter="today" href="{{ route('field.pwa', ['bill_q' => $billQuery, 'bill_ews' => 'today', 'bill_due_day' => $billDueDay, 'bill_sort' => $billSort]) }}#tagihan" style="text-decoration:none;">Hari Ini ({{ $ewsCounts['today'] }})</a>
                        <a class="chip {{ $billEws === 'soon' ? 'is-active' : '' }}" data-ews-filter="soon" href="{{ route('field.pwa', ['bill_q' => $billQuery, 'bill_ews' => 'soon', 'bill_due_day' => $billDueDay, 'bill_sort' => $billSort]) }}#tagihan" style="text-decoration:none;">H-3 ({{ $ewsCounts['soon'] }})</a>
                    </div>

                    <form method="GET" action="{{ route('field.pwa') }}#tagihan" class="filter-row">
                        <input type="hidden" name="bill_q" value="{{ $billQuery }}">
                        <input type="hidden" name="bill_ews" value="{{ $billEws }}">
                        <select name="bill_due_day" class="filter-select" aria-label="Filter tanggal jatuh tempo" onchange="this.form.submit()">
                            <option value="">Semua Tanggal JT</option>
                            @foreach ($dueDayCounts as $day => $cnt)
                                <option value="{{ $day }}" @selected((string) $billDueDay === (string) $day)>Tgl {{ $day }} ({{ $cnt }})</option>
                            @endforeach
                        </select>
                        <select name="bill_sort" class="filter-select" aria-label="Urutkan tagihan" onchange="this.form.submit()">
                            <option value="urgent" @selected($billSort === 'urgent')>Paling Mendesak</option>
                            <option value="amount" @selected($billSort === 'amount')>Nominal Terbesar</option>
                            <option value="name" @selected($billSort === 'name')>Nama A-Z</option>
                        </select>
                    </form>
                </div>

                <div class="live-summary">
                    <span><strong id="visibleBillCount">{{ $billingPaginator ? $billingPaginator->total() : count($billingItems) }}</strong> pelanggan (hal. {{ $billingPaginator ? $billingPaginator->currentPage() : 1 }}/{{ $billingPaginator ? $billingPaginator->lastPage() : 1 }})</span>
                    <span>Total <strong id="visibleBillTotal">{{ \App\Support\Money::formatRupiah($totalDue) }}</strong></span>
                </div>

                <div class="stack grid-2" id="billingGrid">
                    @forelse ($billingItems as $item)
                        @php $cust = $item['customer']; @endphp
                        <article class="card"
                            data-search-item
                            data-search="{{ $item['search_key'] }}"
                            data-bill-card
                            data-ews="{{ $item['ews_level'] }}"
                            data-due-day="{{ $item['due_day'] }}"
                            data-score="{{ $item['ews_score'] }}"
                            data-amount="{{ $item['due_amount'] }}"
                            data-name="{{ mb_strtolower($cust->name) }}">
                            <div class="card-top">
                                <span class="card-sub" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px;">{{ $cust->code }} · Tgl {{ $item['due_day'] }}</span>
                                <span class="status-dot-text {{ $item['ews_pill_class'] }}">{{ $item['ews_label'] }}</span>
                            </div>
                            <div>
                                <div class="card-title">{{ $cust->name }}</div>
                                <div class="card-sub">{{ $cust->area?->name ?? '-' }} · {{ $cust->address }}</div>
                                <div class="card-sub" style="margin-top: 2px;">{{ $cust->package?->name ?? '-' }} · JT {{ $item['due_date_label'] }}</div>
                            </div>
                            <div class="bill-foot">
                                <span class="card-amount">{{ \App\Support\Money::formatRupiah($item['due_amount']) }}</span>
                                <div class="bill-actions-compact">
                                    @if ($cust->latitude && $cust->longitude)
                                        <a class="btn btn-soft" href="https://maps.google.com/?q={{ $cust->latitude }},{{ $cust->longitude }}" target="_blank" rel="noopener">Peta</a>
                                    @endif
                                    <a class="btn btn-wa-outline" href="{{ $item['wa_url'] }}" target="_blank" rel="noopener">WA</a>
                                    <button type="button" class="btn btn-pay"
                                        data-pay-btn
                                        data-customer-id="{{ $cust->id }}"
                                        data-customer-name="{{ $cust->name }}"
                                        data-amount="{{ $item['due_amount'] }}">
                                        Bayar
                                    </button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty">
                            <strong>Semua tagihan lunas.</strong>
                            Tidak ada tagihan terbuka di daftar Anda.
                        </div>
                    @endforelse
                </div>
                @if ($billingPaginator && $billingPaginator->hasPages())
                    <nav aria-label="Halaman tagihan" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:12px;">
                        @if ($billingPaginator->onFirstPage())
                            <span class="sec-pill" style="opacity:0.45;pointer-events:none;">Sebelumnya</span>
                        @else
                            <a class="sec-pill" href="{{ $billingPaginator->previousPageUrl() }}#tagihan" style="text-decoration:none;">Sebelumnya</a>
                        @endif
                        <span style="font-size:12px;color:var(--muted);">Halaman {{ $billingPaginator->currentPage() }} dari {{ $billingPaginator->lastPage() }}</span>
                        @if ($billingPaginator->hasMorePages())
                            <a class="sec-pill" href="{{ $billingPaginator->nextPageUrl() }}#tagihan" style="text-decoration:none;">Berikutnya</a>
                        @else
                            <span class="sec-pill" style="opacity:0.45;pointer-events:none;">Berikutnya</span>
                        @endif
                    </nav>
                @endif
                <div class="empty" id="billingFilterEmpty" hidden>
                    <strong>Tidak ada tagihan cocok.</strong>
                    Coba ubah filter tanggal atau status EWS.
                </div>
            </section>

            {{-- ==================== VIEW: SETORAN ==================== --}}
            <section class="view" data-view="setoran">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>Ringkasan Setoran</h2>
                    <span class="back-row-spacer"></span>
                    <button type="button" class="sec-pill" data-go="rekening">QRIS &amp; Rek</button>
                </div>

                <div class="setoran-top-grid">
                    <div class="setoran-hero">
                        <div class="setoran-top">
                            <span class="setoran-kicker">Setoran {{ $currentMonthLabel }}</span>
                            <span class="setoran-rate">{{ $collectionPercent }}% terkumpul</span>
                        </div>
                        <div class="setoran-split">
                            <div class="setoran-metric">
                                <div class="setoran-metric-lbl">Tunai Hari Ini</div>
                                <div class="setoran-metric-val">{{ \App\Support\Money::formatRupiah($todayCashCollected) }}</div>
                                <div class="setoran-metric-sub">{{ $todayCashCount }} transaksi</div>
                            </div>
                            <div class="setoran-metric">
                                <div class="setoran-metric-lbl">Tunai Bulan Ini</div>
                                <div class="setoran-metric-val">{{ \App\Support\Money::formatRupiah($monthCashCollected) }}</div>
                                <div class="setoran-metric-sub">{{ $monthCashCount }} transaksi</div>
                            </div>
                        </div>
                        <div class="hero-bar" style="margin-bottom: 0;">
                            <div class="hero-bar-fill" @style(["width: {$collectionPercent}%"])></div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="kv-row">
                            <span class="k">Bulan Lalu ({{ $lastMonthLabel }})</span>
                            <span class="v">{{ \App\Support\Money::formatRupiah($lastMonthCashCollected) }} <span style="font-weight: 500; color: var(--muted); font-size: 12px;">({{ $lastMonthCashCount }})</span></span>
                        </div>
                        <div class="kv-row">
                            <span class="k">Sisa Belum Tertagih</span>
                            <span class="v" @style(['color: '.($totalDue > 0 ? 'var(--danger)' : 'var(--ok)')])>{{ \App\Support\Money::formatRupiah($totalDue) }}</span>
                        </div>
                        <div class="kv-row">
                            <span class="k">Estimasi Komisi ({{ $user->commissionRateLabel() }})</span>
                            <span class="v">{{ \App\Support\Money::formatRupiah($user->calculateCollectorCommission($monthCashCollected, $monthCashCount)) }}</span>
                        </div>
                        <div class="kv-row">
                            <span class="k">Total Tunai Tercatat</span>
                            <span class="v">{{ \App\Support\Money::formatRupiah($totalCashAllTime) }} <span style="font-weight: 500; color: var(--muted); font-size: 12px;">({{ $totalCashAllTimeCount }})</span></span>
                        </div>
                    </div>
                </div>

                {{-- Posisi Kas & Serah Terima Setoran ke Owner/Admin --}}
                <div class="card" style="margin-bottom: 14px;">
                    <div class="card-top" style="margin-bottom: 8px;">
                        <div>
                            <div class="card-title">Setoran Kas ke Owner / Admin</div>
                            <div class="card-sub">Catat saat Anda menyerahkan uang tunai atau transfer ke Owner/Admin. Jika tidak membawa HP, Admin/Owner dapat mencatat langsung.</div>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-bottom: 10px;">
                        <div style="background: var(--bg-soft, #f8fafc); border: 1px solid var(--line, #e2e8f0); border-radius: 10px; padding: 8px 10px;">
                            <div style="font-size: 10.5px; color: var(--muted);">Belum Disetor</div>
                            <div @style(['font-size: 13.5px', 'font-weight: 800', 'color: '.($depositSummary['cash_on_hand'] > 0 ? '#d97706' : 'var(--ok)')])>{{ \App\Support\Money::formatRupiah($depositSummary['cash_on_hand']) }}</div>
                        </div>
                        <div style="background: var(--bg-soft, #f8fafc); border: 1px solid var(--line, #e2e8f0); border-radius: 10px; padding: 8px 10px;">
                            <div style="font-size: 10.5px; color: var(--muted);">Menunggu</div>
                            <div style="font-size: 13.5px; font-weight: 800;">{{ \App\Support\Money::formatRupiah($depositSummary['total_pending']) }}</div>
                        </div>
                        <div style="background: var(--bg-soft, #f8fafc); border: 1px solid var(--line, #e2e8f0); border-radius: 10px; padding: 8px 10px;">
                            <div style="font-size: 10.5px; color: var(--muted);">Sudah Diterima</div>
                            <div style="font-size: 13.5px; font-weight: 800; color: var(--ok);">{{ \App\Support\Money::formatRupiah($depositSummary['total_approved']) }}</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-pay" style="width: 100%; justify-content: center;" id="openDepositBtn">
                        Setor ke Owner / Admin
                    </button>
                </div>

                @if ($myDeposits->isNotEmpty())
                    <div class="sec-head">
                        <h2>Riwayat Setoran ke Owner</h2>
                    </div>
                    <div class="stack grid-2" style="margin-bottom: 14px;">
                        @foreach ($myDeposits as $dep)
                            @php
                                $depTone = match ($dep->status) {
                                    \App\Enums\CollectorDepositStatus::Approved => 'st-ok',
                                    \App\Enums\CollectorDepositStatus::Rejected => 'st-danger',
                                    default => 'st-warn',
                                };
                            @endphp
                            <article class="card">
                                <div class="card-top">
                                    <span class="code-pill">{{ $dep->code }}</span>
                                    <span class="status-pill {{ $depTone }}">{{ $dep->status->shortLabel() }}</span>
                                </div>
                                <div class="card-top">
                                    <div>
                                        <div class="card-title">{{ \App\Support\Money::formatRupiah($dep->amount) }}</div>
                                        <div class="card-sub">{{ $dep->methodLabel() }} · {{ $dep->sourceLabel() }}</div>
                                    </div>
                                    <span class="card-sub">{{ $dep->deposited_at?->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                @if ($dep->receiver)
                                    <div class="card-sub">Diterima oleh: <strong>{{ $dep->receiver->name }}</strong></div>
                                @endif
                                @if ($dep->reject_reason)
                                    <div class="card-sub" style="color: var(--danger);">Alasan ditolak: {{ $dep->reject_reason }}</div>
                                @endif
                                @if ($dep->notes)
                                    <div class="card-sub">{{ $dep->notes }}</div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif

                <div class="sec-head">
                    <h2>Transaksi Tunai Terakhir</h2>
                    @if ($totalDue > 0)
                        <button type="button" class="sec-pill" data-go="tagihan">Tagih &rsaquo;</button>
                    @endif
                </div>

                <div class="chips" role="group" aria-label="Filter periode transaksi">
                    <button type="button" class="chip is-active" data-setoran-filter="all">Semua ({{ $recentPayments->count() }})</button>
                    <button type="button" class="chip" data-setoran-filter="today">Hari Ini ({{ $todayCashCount }})</button>
                    <button type="button" class="chip" data-setoran-filter="month">Bulan Ini ({{ $monthCashCount }})</button>
                </div>

                <div class="live-summary" style="border-top: none; padding-top: 0;">
                    <span><strong id="visibleReceiptCount">{{ $recentPayments->count() }}</strong> kwitansi</span>
                    <span>Total <strong id="visibleReceiptTotal">{{ \App\Support\Money::formatRupiah((int) $recentPayments->sum('amount')) }}</strong></span>
                </div>

                <div class="stack grid-2" id="setoranList">
                    @forelse ($recentPayments as $pay)
                        @php
                            $isTodayPay = $pay->paid_at !== null && $pay->paid_at->isToday();
                            $isMonthPay = $pay->paid_at !== null && $pay->paid_at->isSameMonth(now());
                        @endphp
                        <article class="card"
                            data-receipt-card
                            data-is-today="{{ $isTodayPay ? '1' : '0' }}"
                            data-is-month="{{ $isMonthPay ? '1' : '0' }}"
                            data-amount="{{ (int) $pay->amount }}">
                            <div class="card-top">
                                <span class="card-sub" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px;">{{ $pay->receipt_number }}</span>
                                <span class="card-sub">{{ $pay->paid_at?->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <div class="card-top">
                                <div style="min-width: 0;">
                                    <div class="card-title">{{ $pay->customer?->name ?? '-' }}</div>
                                    @if ($pay->notes)
                                        <div class="card-sub" style="margin-top: 1px;">{{ $pay->notes }}</div>
                                    @endif
                                </div>
                                <span class="card-amount" style="flex-shrink: 0;">{{ \App\Support\Money::formatRupiah($pay->amount) }}</span>
                            </div>
                            <div class="bill-foot" style="padding-top: 8px;">
                                <span class="status-dot-text st-ok">Tunai</span>
                                <a class="btn-pdf-mini" href="{{ route('admin.downloads.receipt', $pay) }}">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                                    Kwitansi PDF
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="empty">
                            <strong>Belum ada transaksi tunai.</strong>
                            Pembayaran tunai yang Anda catat akan muncul di sini beserta kwitansi PDF.
                        </div>
                    @endforelse
                </div>
                <div class="empty" id="setoranFilterEmpty" hidden>
                    <strong>Belum ada transaksi pada periode ini.</strong>
                    Coba pilih tab &ldquo;Semua&rdquo; untuk melihat riwayat transaksi sebelumnya.
                </div>
            </section>

            {{-- ==================== VIEW: PELANGGAN ==================== --}}
            <section class="view" data-view="pelanggan">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>Pelanggan Saya ({{ $customerCounts['all'] }})</h2>
                </div>

                <form method="GET" action="{{ route('field.pwa') }}#pelanggan" style="display:flex;gap:8px;margin-bottom:8px;">
                    <input type="hidden" name="cust_filter" value="{{ $custFilter }}">
                    <input type="search" name="cust_q" value="{{ $custQuery }}" placeholder="Cari nama, kode, alamat, area di server..." class="filter-select" style="flex:1;min-width:0;" aria-label="Cari pelanggan di server">
                    <button type="submit" class="sec-pill" style="white-space:nowrap;">Cari</button>
                    @if ($custQuery !== '' || $custFilter !== 'all')
                        <a href="{{ route('field.pwa') }}#pelanggan" class="sec-pill" style="white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </form>

                <div class="chips" role="group" aria-label="Filter status pelanggan">
                    <a class="chip {{ $custFilter === 'all' ? 'is-active' : '' }}" data-cust-filter="all" href="{{ route('field.pwa', ['cust_q' => $custQuery, 'cust_filter' => 'all']) }}#pelanggan" style="text-decoration:none;">Semua ({{ $customerCounts['all'] }})</a>
                    <a class="chip {{ $custFilter === 'active' ? 'is-active' : '' }}" data-cust-filter="active" href="{{ route('field.pwa', ['cust_q' => $custQuery, 'cust_filter' => 'active']) }}#pelanggan" style="text-decoration:none;">Aktif ({{ $customerCounts['active'] }})</a>
                    <a class="chip {{ $custFilter === 'isolated' ? 'is-active' : '' }}" data-cust-filter="isolated" href="{{ route('field.pwa', ['cust_q' => $custQuery, 'cust_filter' => 'isolated']) }}#pelanggan" style="text-decoration:none;">Isolir ({{ $customerCounts['isolated'] }})</a>
                    <a class="chip {{ $custFilter === 'unpaid' ? 'is-active' : '' }}" data-cust-filter="unpaid" href="{{ route('field.pwa', ['cust_q' => $custQuery, 'cust_filter' => 'unpaid']) }}#pelanggan" style="text-decoration:none;">Menunggak ({{ $customerCounts['unpaid'] }})</a>
                </div>

                <div class="live-summary" style="border-top: none; padding-top: 0;">
                    <span><strong id="visibleCustCount">{{ $customerPaginator ? $customerPaginator->total() : $allMyCustomers->count() }}</strong> pelanggan (hal. {{ $customerPaginator ? $customerPaginator->currentPage() : 1 }}/{{ $customerPaginator ? $customerPaginator->lastPage() : 1 }})</span>
                    <span style="font-size: 11.5px;">Urut nama A-Z</span>
                </div>

                <div class="stack grid-2" id="customerGrid">
                    @forelse ($allMyCustomers as $cust)
                        @php
                            $custDue = (int) $cust->invoices->sum(fn ($i) => $i->remaining_amount);
                            $isIsolated = $cust->status === \App\Enums\CustomerStatus::Isolated;
                            $key = mb_strtolower($cust->name.' '.$cust->code.' '.$cust->address.' '.($cust->area?->name ?? '').' '.($cust->package?->name ?? ''));
                        @endphp
                        <article class="card"
                            data-search-item
                            data-search="{{ $key }}"
                            data-cust-card
                            data-cust-status="{{ $cust->status->value }}"
                            data-cust-unpaid="{{ $custDue > 0 ? '1' : '0' }}">
                            <div class="card-top">
                                <span class="card-sub" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px;">{{ $cust->code }} · Tgl {{ $cust->due_day }}</span>
                                <span class="status-dot-text {{ $isIsolated ? 'st-danger' : 'st-ok' }}">
                                    {{ $cust->status->label() }}
                                </span>
                            </div>
                            <div>
                                <div class="card-title">{{ $cust->name }}</div>
                                <div class="card-sub">{{ $cust->area?->name ?? '-' }} · {{ $cust->address }}</div>
                                <div class="card-sub" style="margin-top: 2px;">{{ $cust->package?->name ?? '-' }} · {{ \App\Support\Money::formatRupiah((int) ($cust->package?->price ?? 0)) }}/bln</div>
                            </div>
                            <div class="bill-foot">
                                @if ($custDue > 0)
                                    <span class="card-amount">{{ \App\Support\Money::formatRupiah($custDue) }}</span>
                                @else
                                    <span class="status-dot-text st-ok" style="font-size: 13px; font-weight: 700;">Lunas</span>
                                @endif
                                <div class="bill-actions-compact">
                                    @if ($cust->latitude && $cust->longitude)
                                        <a class="btn btn-soft" href="https://maps.google.com/?q={{ $cust->latitude }},{{ $cust->longitude }}" target="_blank" rel="noopener">Peta</a>
                                    @endif
                                    <a class="btn btn-wa-outline" href="https://wa.me/{{ $cust->phone }}" target="_blank" rel="noopener">WA</a>
                                    <button type="button" class="btn btn-pay"
                                        data-pay-btn
                                        data-customer-id="{{ $cust->id }}"
                                        data-customer-name="{{ $cust->name }}"
                                        data-amount="{{ $custDue > 0 ? $custDue : (int) ($cust->package?->price ?? 0) }}">
                                        Bayar
                                    </button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty">Belum ada pelanggan yang dipetakan ke akun Anda.</div>
                    @endforelse
                </div>
                @if ($customerPaginator && $customerPaginator->hasPages())
                    <nav aria-label="Halaman pelanggan" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:12px;">
                        @if ($customerPaginator->onFirstPage())
                            <span class="sec-pill" style="opacity:0.45;pointer-events:none;">Sebelumnya</span>
                        @else
                            <a class="sec-pill" href="{{ $customerPaginator->previousPageUrl() }}#pelanggan" style="text-decoration:none;">Sebelumnya</a>
                        @endif
                        <span style="font-size:12px;color:var(--muted);">Halaman {{ $customerPaginator->currentPage() }} dari {{ $customerPaginator->lastPage() }}</span>
                        @if ($customerPaginator->hasMorePages())
                            <a class="sec-pill" href="{{ $customerPaginator->nextPageUrl() }}#pelanggan" style="text-decoration:none;">Berikutnya</a>
                        @else
                            <span class="sec-pill" style="opacity:0.45;pointer-events:none;">Berikutnya</span>
                        @endif
                    </nav>
                @endif
                <div class="empty" id="customerFilterEmpty" hidden>
                    <strong>Tidak ada pelanggan cocok.</strong>
                    Ubah filter status atau kata kunci pencarian.
                </div>
            </section>
        @endif

        {{-- ==================== VIEW: RUTE PETA (KOLEKTOR) ==================== --}}
        @if ($canSeeBilling)
            <section class="view" data-view="rute">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>Rute Peta Pelanggan</h2>
                </div>
                <div class="stack grid-2">
                    @forelse ($mappedCustomers as $cust)
                        <article class="card">
                            <div class="card-top">
                                <span class="code-pill">{{ $cust->code }}</span>
                                <span class="status-pill {{ $cust->status === \App\Enums\CustomerStatus::Isolated ? 'st-danger' : 'st-ok' }}">
                                    {{ $cust->status->label() }}
                                </span>
                            </div>
                            <div>
                                <div class="card-title">{{ $cust->name }}</div>
                                <div class="card-sub">{{ $cust->area?->name ?? '-' }} · {{ $cust->address }}</div>
                            </div>
                            <div class="card-actions">
                                <a class="btn btn-pay" href="https://maps.google.com/?q={{ $cust->latitude }},{{ $cust->longitude }}" target="_blank" rel="noopener">Buka Maps</a>
                                <a class="btn btn-wa" href="https://wa.me/{{ $cust->phone }}" target="_blank" rel="noopener">WA</a>
                            </div>
                        </article>
                    @empty
                        <div class="empty">
                            <strong>Belum ada titik GPS pelanggan.</strong>
                            Tambahkan koordinat GPS di data pelanggan agar muncul di rute penagihan.
                        </div>
                    @endforelse
                </div>
            </section>
        @endif

        {{-- ==================== VIEW: QRIS & REKENING (KOLEKTOR) ==================== --}}
        @if ($canSeeBilling)
            <section class="view" data-view="rekening">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>QRIS &amp; Rekening Resmi</h2>
                    <span class="back-row-spacer"></span>
                    @if (! empty($paymentChannels) || $qrisInfo['has_image'])
                        <button type="button" class="channel-copy-btn" data-copy-text="{{ $paymentShareText }}" data-copy-label="Salin Semua">Salin Semua</button>
                    @endif
                </div>

                <div class="rekening-layout">
                    <div class="card" style="padding: 18px; justify-items: center;">
                        <div class="sec-head" style="width: 100%;">
                            <h2>QRIS Statis</h2>
                            <span class="status-dot-text {{ $qrisInfo['has_image'] ? 'st-ok' : 'st-warn' }}">
                                {{ $qrisInfo['has_image'] ? 'Siap Scan' : 'Belum diunggah' }}
                            </span>
                        </div>
                        @if ($qrisInfo['has_image'])
                            <div class="qris-frame">
                                <img src="{{ route('field.pwa.qris') }}" alt="QRIS {{ $qrisInfo['merchant_name'] ?: $businessName }}">
                            </div>
                            <div class="qris-meta">
                                <div class="qris-merchant">{{ $qrisInfo['merchant_name'] ?: $businessName }}</div>
                                @if ($qrisInfo['nmid'] !== '')
                                    <div class="qris-nmid">NMID: {{ $qrisInfo['nmid'] }}</div>
                                @endif
                            </div>
                            <div class="pay-transfer-note" style="width: 100%; text-align: center;">
                                Arahkan kamera pelanggan ke kode QR di atas, lalu minta foto bukti bayar untuk verifikasi Admin.
                            </div>
                        @else
                            <div class="empty" style="width: 100%;">
                                <strong>Gambar QRIS belum tersedia.</strong>
                                Owner atau Admin dapat mengunggah gambar QRIS statis melalui menu Pengaturan Sistem.
                            </div>
                        @endif
                    </div>

                    <div class="card" style="padding: 16px;">
                        <div class="sec-head">
                            <h2>Transfer Bank &amp; E-Wallet</h2>
                            <span class="card-sub">{{ count($paymentChannels) }} kanal</span>
                        </div>
                        @if (! empty($paymentChannels))
                            <div class="stack">
                                @foreach ($paymentChannels as $ch)
                                    <div class="channel-card">
                                        <div class="channel-top">
                                            <span class="channel-provider">{{ $ch['provider'] }}</span>
                                            <span class="channel-badge {{ $ch['type'] === 'ewallet' ? 'is-ewallet' : '' }}">
                                                {{ $ch['type'] === 'ewallet' ? 'E-Wallet' : 'Bank' }}
                                            </span>
                                        </div>
                                        <div class="channel-row">
                                            <div style="min-width: 0;">
                                                <div class="channel-number">{{ $ch['account_number'] !== '' ? $ch['account_number'] : '-' }}</div>
                                                @if ($ch['account_name'] !== '')
                                                    <div class="channel-name">a.n. {{ $ch['account_name'] }}</div>
                                                @endif
                                            </div>
                                            @if ($ch['account_number'] !== '')
                                                <button type="button" class="channel-copy-btn" data-copy-text="{{ $ch['account_number'] }}" data-copy-label="Salin">Salin</button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="pay-transfer-note">
                                Setelah pelanggan transfer, simpan bukti dan arahkan konfirmasi ke Admin atau Portal Pelanggan agar kwitansi resmi terbit.
                            </div>
                        @else
                            <div class="empty">
                                <strong>Belum ada rekening atau e-wallet.</strong>
                                Tambahkan nomor rekening &amp; e-wallet di Pengaturan Sistem agar kolektor tidak perlu mencari manual.
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- ==================== VIEW: RIWAYAT (TEKNISI) ==================== --}}
        <section class="view" data-view="riwayat">
            <div class="back-row">
                <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                <h2>Riwayat Kerja</h2>
            </div>
            <div class="card">
                <div class="kv-row">
                    <span class="k">Tiket Selesai Bulan Ini</span>
                    <span class="v">{{ $resolvedMonthCount }} tiket</span>
                </div>
                <div class="kv-row">
                    <span class="k">Pendaftaran Diajukan</span>
                    <span class="v">{{ $myLeads->count() }} calon pelanggan</span>
                </div>
            </div>
            @if ($myLeads->isNotEmpty())
                <div class="stack">
                    @foreach ($myLeads as $lead)
                        <div class="card">
                            <div class="card-top">
                                <span class="card-title">{{ $lead->name }}</span>
                                <span class="status-pill st-info">{{ $lead->status_label }}</span>
                            </div>
                            <div class="card-sub">{{ $lead->area?->name ?? '-' }} · {{ $lead->address }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- ==================== VIEW: DAFTAR PASANG BARU ==================== --}}
        <section class="view" data-view="daftar">
            <div class="back-row">
                <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                <h2>Daftar Pasang Baru</h2>
            </div>

            <div class="daftar-layout">
            <div class="card" style="padding: 16px;">
                <form method="POST" action="{{ route('field.pwa.register') }}" id="leadRegisterForm" style="display: grid; gap: 14px; min-width: 0; max-width: 100%;">
                    @csrf
                    <div class="form-section-title is-first">Data Calon Pelanggan</div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="lead_name">Nama Lengkap</label>
                            <input id="lead_name" name="name" type="text" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required>
                        </div>
                        <div class="field">
                            <label for="lead_phone">Nomor WhatsApp</label>
                            <input id="lead_phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" placeholder="081234567890" required>
                            <span class="field-hint">Awali dengan 08 atau 62 - dirapikan otomatis.</span>
                        </div>
                    </div>

                    <div class="form-section-title">Lokasi &amp; Paket</div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="lead_area_id">Wilayah</label>
                            <select id="lead_area_id" name="area_id">
                                <option value="">-- Pilih wilayah --</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}" @selected(old('area_id', $defaultAreaId) == $area->id)>{{ $area->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="lead_package_id">Pilihan Paket</label>
                            <select id="lead_package_id" name="package_id">
                                <option value="" data-price="" data-speed="">-- Pilih paket --</option>
                                @foreach ($packages as $pkg)
                                    <option value="{{ $pkg->id }}" data-price="{{ (int) $pkg->price }}" data-speed="{{ $pkg->speed_mbps }}" @selected(old('package_id') == $pkg->id)>
                                        {{ $pkg->name }} ({{ \App\Support\Money::formatRupiah($pkg->price) }}/bln)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pkg-summary-strip span-full" id="leadPkgSummary" hidden>
                            <span id="leadPkgName">-</span>
                            <strong id="leadPkgPrice">-</strong>
                        </div>
                        <div class="field span-full">
                            <label for="lead_address">Alamat Pemasangan</label>
                            <textarea id="lead_address" name="address" placeholder="Nama jalan, no. rumah, RT/RW, patokan..." required>{{ old('address') }}</textarea>
                        </div>
                    </div>

                    <div class="form-section-title">Koordinat &amp; Catatan (Opsional)</div>
                    <div class="form-grid">
                        <div class="field span-full">
                            <label>Koordinat GPS</label>
                            <div class="gps-row">
                                <input id="lead_lat" name="latitude" type="text" inputmode="decimal" value="{{ old('latitude') }}" placeholder="Latitude">
                                <input id="lead_lng" name="longitude" type="text" inputmode="decimal" value="{{ old('longitude') }}" placeholder="Longitude">
                            </div>
                            <div class="gps-bar">
                                <span class="gps-status" id="gpsStatus">Belum mengambil titik lokasi.</span>
                                <button type="button" class="btn btn-soft" id="grabGpsBtn" style="height: 34px; padding: 0 12px; font-size: 12px; flex-shrink: 0;">Ambil GPS</button>
                            </div>
                        </div>
                        <div class="field span-full">
                            <label for="lead_notes">Catatan</label>
                            <input id="lead_notes" name="notes" type="text" value="{{ old('notes') }}" placeholder="Patokan rumah / waktu survei yang diminta">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-pay" id="leadSubmitBtn" style="height: 44px; width: 100%; font-size: 13.5px;">Simpan Pendaftaran</button>
                </form>
            </div>

            <div>
                <div class="sec-head" style="margin-bottom: 10px;">
                    <h2>Pendaftaran Saya ({{ $myLeads->count() }})</h2>
                </div>
                @if ($myLeads->isNotEmpty())
                    <div class="stack">
                        @foreach ($myLeads as $lead)
                            @php
                                $st = match ($lead->status) {
                                    'installed' => 'st-ok',
                                    'scheduled' => 'st-warn',
                                    'cancelled' => 'st-danger',
                                    default => 'st-info',
                                };
                            @endphp
                            <article class="card">
                                <div class="card-top">
                                    <span class="card-title" style="min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $lead->name }}</span>
                                    <span class="status-dot-text {{ $st }}" style="flex-shrink: 0;">{{ $lead->status_label }}</span>
                                </div>
                                <div class="card-sub">{{ $lead->phone }} · {{ $lead->package?->name ?? 'Paket belum dipilih' }}</div>
                                <div class="card-sub">{{ $lead->area?->name ?? '-' }} · {{ $lead->address }}</div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="empty">
                        <strong>Belum ada pendaftaran.</strong>
                        Calon pelanggan yang Anda daftarkan akan tampil di sini beserta statusnya.
                    </div>
                @endif
            </div>
            </div>
        </section>

        {{-- ==================== VIEW: TIKET & PASANG (TEKNISI/ADMIN) ==================== --}}
        @if ($canSeeTickets)
            <section class="view" data-view="tiket">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>Tiket Gangguan ({{ $tickets->count() }})</h2>
                </div>
                <div class="stack grid-2">
                    @forelse ($tickets as $t)
                        @php
                            $prio = $t->priority?->value ?? 'medium';
                            $ticketTitle = $t->customer?->name ?? ($t->odp ? $t->odp->code.' · '.$t->odp->name : ($t->router?->name ?? $t->category));
                            $key = mb_strtolower($ticketTitle.' '.$t->code.' '.$t->category.' '.$t->description);
                        @endphp
                        <article class="card" data-search-item data-search="{{ $key }}">
                            <div class="card-top">
                                <span class="code-pill">{{ $t->code }}@if ($t->source === 'auto_monitoring') · Otomatis @endif</span>
                                <span class="status-pill {{ in_array($prio, ['urgent', 'high'], true) ? 'st-danger' : 'st-info' }}">{{ $t->priority?->label() ?? 'Sedang' }}</span>
                            </div>
                            <div>
                                <div class="card-title">{{ $ticketTitle }}</div>
                                <div class="card-sub">{{ $t->category }} - {{ $t->description }}</div>
                            </div>
                            <div class="card-actions">
                                @if ($t->customer?->phone)
                                    <a class="btn btn-wa" href="https://wa.me/{{ $t->customer->phone }}" target="_blank" rel="noopener">WA</a>
                                @endif
                                <a class="btn btn-pay" href="/admin/tickets/{{ $t->id }}/edit">Tindak Lanjut</a>
                            </div>
                        </article>
                    @empty
                        <div class="empty">Tidak ada tiket gangguan aktif.</div>
                    @endforelse
                </div>
            </section>

            <section class="view" data-view="pasang">
                <div class="back-row">
                    <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                    <h2>Jadwal Pemasangan ({{ $installs->count() }})</h2>
                </div>
                <div class="stack grid-2">
                    @forelse ($installs as $lead)
                        <article class="card">
                            <div class="card-top">
                                <span class="card-title">{{ $lead->name }}</span>
                                <span class="status-pill {{ $lead->scheduled_at?->isToday() ? 'st-ok' : 'st-info' }}">
                                    {{ $lead->scheduled_at?->isToday() ? 'Hari ini' : 'Terjadwal' }}
                                </span>
                            </div>
                            <div class="card-sub">{{ $lead->package?->name ?? '-' }} · {{ $lead->scheduled_at?->translatedFormat('d M Y, H:i') ?? 'Belum ditentukan' }}</div>
                            <div class="card-sub">{{ $lead->area?->name ?? '-' }} · {{ $lead->address }}</div>
                            <div class="card-actions">
                                <a class="btn btn-wa" href="https://wa.me/{{ $lead->phone }}" target="_blank" rel="noopener">WA</a>
                                @if ($lead->latitude && $lead->longitude)
                                    <a class="btn btn-soft" href="https://maps.google.com/?q={{ $lead->latitude }},{{ $lead->longitude }}" target="_blank" rel="noopener">Peta</a>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="empty">Tidak ada jadwal pemasangan saat ini.</div>
                    @endforelse
                </div>
            </section>
        @endif

        {{-- ==================== VIEW: PROFIL ==================== --}}
        <section class="view" data-view="profil">
            <div class="back-row">
                <button type="button" class="back-btn" data-go="beranda" aria-label="Kembali">&larr;</button>
                <h2>Profil Saya</h2>
            </div>

            <div class="profil-layout">
                <div class="card">
                    <div class="card-top" style="justify-content: flex-start; gap: 12px;">
                        <span class="avatar-btn" style="width: 48px; height: 48px; font-size: 16px;">{{ $initials }}</span>
                        <div>
                            <div class="card-title">{{ $user->name }}</div>
                            <div class="card-sub">{{ $user->email }} · {{ $roleLabel }}</div>
                        </div>
                    </div>
                    <div>
                        <div class="kv-row">
                            <span class="k">Wilayah Tugas</span>
                            <span class="v">{{ $assignedAreas->isNotEmpty() ? $assignedAreas->pluck('name')->implode(', ') : 'Sesuai penugasan' }}</span>
                        </div>
                        @if ($canSeeBilling)
                            <div class="kv-row">
                                <span class="k">Komisi Penagihan</span>
                                <span class="v">{{ $user->commissionRateLabel() }}</span>
                            </div>
                            <div class="kv-row">
                                <span class="k">Tunai Bulan Ini</span>
                                <span class="v">{{ \App\Support\Money::formatRupiah($monthCashCollected) }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="profil-side">
                    <div class="card">
                        <div class="kv-row" style="border-bottom: none; padding: 2px 0;">
                            <span class="k" style="color: var(--text); font-weight: 600;">Tema Tampilan</span>
                            <button type="button" class="btn btn-soft" id="themeToggle" style="height: 36px; padding: 0 14px;">Terang / Gelap</button>
                        </div>
                    </div>

                    @if ($isAdminOrOwner)
                        <a href="/admin" class="btn btn-pay" style="height: 44px; width: 100%;">Buka Panel Desktop (Admin/Owner)</a>
                    @endif

                    <form method="POST" action="{{ route('field.pwa.logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-danger" style="height: 44px; width: 100%;">Keluar dari Akun</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
    </div>

    {{-- Bottom Navigation (4 tab bersih seperti referensi screenshot) --}}
    <nav class="bottom-nav" aria-label="Navigasi utama">
        <div class="bottom-nav-inner">
            <button type="button" class="nav-tab is-active" data-go="beranda">
                <span class="nav-icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </span>
                <span>Beranda</span>
            </button>

            @if ($canSeeBilling)
                <button type="button" class="nav-tab" data-go="tagihan">
                    <span class="nav-icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8"/></svg>
                    </span>
                    <span>Tagihan</span>
                </button>
                <button type="button" class="nav-tab" data-go="daftar">
                    <span class="nav-icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                    </span>
                    <span>Daftar</span>
                </button>
            @else
                <button type="button" class="nav-tab" data-go="tiket">
                    <span class="nav-icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </span>
                    <span>Tiket</span>
                </button>
                <button type="button" class="nav-tab" data-go="pasang">
                    <span class="nav-icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </span>
                    <span>Pasang</span>
                </button>
            @endif

            <button type="button" class="nav-tab" data-go="profil">
                <span class="nav-icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                </span>
                <span>Profil</span>
            </button>
        </div>
    </nav>

    {{-- Bottom Sheet Modal: Catat Pembayaran Tunai (keyboard-safe flex scroll) --}}
    @if ($canSeeBilling)
        <div class="sheet-backdrop" id="paySheet" role="dialog" aria-modal="true" aria-labelledby="paySheetTitle">
            <div class="sheet" id="paySheetPanel">
                <div class="sheet-head-wrap">
                    <div class="sheet-handle" aria-hidden="true"></div>
                    <div class="sheet-head">
                        <h3 id="paySheetTitle">Catat Pembayaran Tunai</h3>
                        <button type="button" class="sheet-close" id="paySheetClose" aria-label="Tutup">&times;</button>
                    </div>
                </div>
                <form method="POST" action="{{ route('field.pwa.payments') }}" id="paySheetForm" class="sheet-form">
                    @csrf
                    <input type="hidden" id="pay_customer_id" name="customer_id" required>

                    <div class="sheet-body">
                        <div class="pay-tabs" role="tablist" aria-label="Metode pembayaran">
                            <button type="button" class="pay-tab is-active" role="tab" aria-selected="true" data-pay-tab="cash">Catat Tunai</button>
                            <button type="button" class="pay-tab" role="tab" aria-selected="false" data-pay-tab="transfer">QRIS / Transfer</button>
                        </div>

                        <div id="payTabCash" style="display: grid; gap: 12px;">
                        <div class="field">
                            <label for="pay_customer_search">Pelanggan</label>
                            <div class="pay-selected-card" id="paySelectedCard" hidden>
                                <div style="min-width: 0;">
                                    <div class="pay-selected-name" id="paySelectedName">-</div>
                                    <div class="pay-selected-meta" id="paySelectedMeta">-</div>
                                </div>
                                <button type="button" class="mini-chip" id="payChangeCustomer" style="flex-shrink: 0;">Ganti</button>
                            </div>

                            <div id="payPickerWrap" style="display: grid; gap: 6px;">
                                <input id="pay_customer_search" type="search" placeholder="Cari nama, kode, atau wilayah..." autocomplete="off">
                                <div class="pay-picker-list" id="payPickerList">
                                    @foreach ($allMyCustomers as $cust)
                                        @php
                                            $custDue = (int) $cust->invoices->sum(fn ($i) => $i->remaining_amount);
                                            $custInvCnt = $cust->invoices->count();
                                            $custSearch = mb_strtolower($cust->name.' '.$cust->code.' '.($cust->area?->name ?? ''));
                                        @endphp
                                        <button type="button" class="pay-picker-item"
                                            data-pick-customer
                                            data-id="{{ $cust->id }}"
                                            data-name="{{ $cust->name }}"
                                            data-code="{{ $cust->code }}"
                                            data-phone="{{ $cust->phone }}"
                                            data-package="{{ $cust->package?->name ?? '-' }}"
                                            data-status="{{ $cust->status->label() }}"
                                            data-due="{{ $custDue }}"
                                            data-inv-count="{{ $custInvCnt }}"
                                            data-search="{{ $custSearch }}">
                                            <div style="min-width: 0;">
                                                <div class="pay-picker-name">{{ $cust->name }}</div>
                                                <div class="pay-picker-meta">{{ $cust->code }} · {{ $cust->area?->name ?? '-' }}</div>
                                            </div>
                                            <span class="status-dot-text {{ $custDue > 0 ? 'st-warn' : 'st-ok' }}" style="flex-shrink: 0;">
                                                {{ $custDue > 0 ? \App\Support\Money::formatRupiah($custDue) : 'Lunas' }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="field">
                            <label for="pay_amount">Nominal Tunai</label>
                            <div class="money-wrap">
                                <span class="money-prefix">Rp</span>
                                <input id="pay_amount" name="amount" type="number" min="1" inputmode="numeric" placeholder="0" required>
                            </div>
                            <div class="quick-pills">
                                <button type="button" class="mini-chip is-exact" id="payExactBtn" hidden>Uang Pas</button>
                                <button type="button" class="mini-chip" data-quick-amt="100000">100rb</button>
                                <button type="button" class="mini-chip" data-quick-amt="150000">150rb</button>
                                <button type="button" class="mini-chip" data-quick-amt="200000">200rb</button>
                                <button type="button" class="mini-chip" data-quick-amt="300000">300rb</button>
                            </div>
                            <div class="pay-preview" id="payPreview" hidden></div>
                        </div>

                        <div class="field">
                            <label for="pay_notes">Catatan (opsional)</label>
                            <input id="pay_notes" name="notes" type="text" placeholder="Contoh: titip bayar di rumah">
                            <div class="quick-pills">
                                <button type="button" class="mini-chip" data-quick-note="Bayar di rumah">Bayar di rumah</button>
                                <button type="button" class="mini-chip" data-quick-note="Titip keluarga">Titip keluarga</button>
                                <button type="button" class="mini-chip" data-quick-note="Bayar 2 bulan">Bayar 2 bulan</button>
                            </div>
                        </div>
                        </div>

                        {{-- Tab 2: QRIS & Transfer Manual (siap scan / salin / kirim ke WA pelanggan) --}}
                        <div id="payTabTransfer" style="display: grid; gap: 11px;" hidden>
                            <div class="sheet-due-banner" id="transferDueBanner" hidden>
                                <div style="min-width: 0;">
                                    <div class="sheet-due-lbl" id="transferCustLabel">Tagihan</div>
                                    <div class="sheet-due-val" id="transferAmtLabel">Rp 0</div>
                                </div>
                                <a href="#" target="_blank" rel="noopener" class="btn btn-wa-outline" id="transferSendWaBtn" style="height: 34px; padding: 0 12px; font-size: 12px; flex-shrink: 0;">Kirim WA</a>
                            </div>

                            @if ($qrisInfo['has_image'])
                                <div style="display: grid; gap: 6px; justify-items: center;">
                                    <div class="qris-frame" style="max-width: 210px; padding: 10px;">
                                        <img src="{{ route('field.pwa.qris') }}" alt="QRIS {{ $qrisInfo['merchant_name'] ?: $businessName }}">
                                    </div>
                                    <div class="qris-meta">
                                        <div class="qris-merchant" style="font-size: 13px;">{{ $qrisInfo['merchant_name'] ?: $businessName }}</div>
                                        @if ($qrisInfo['nmid'] !== '')
                                            <div class="qris-nmid">NMID: {{ $qrisInfo['nmid'] }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if (! empty($paymentChannels))
                                <div style="display: grid; gap: 8px;">
                                    @foreach ($paymentChannels as $ch)
                                        <div class="channel-card">
                                            <div class="channel-top">
                                                <span class="channel-provider">{{ $ch['provider'] }}</span>
                                                <span class="channel-badge {{ $ch['type'] === 'ewallet' ? 'is-ewallet' : '' }}">
                                                    {{ $ch['type'] === 'ewallet' ? 'E-Wallet' : 'Bank' }}
                                                </span>
                                            </div>
                                            <div class="channel-row">
                                                <div style="min-width: 0;">
                                                    <div class="channel-number" style="font-size: 15px;">{{ $ch['account_number'] !== '' ? $ch['account_number'] : '-' }}</div>
                                                    @if ($ch['account_name'] !== '')
                                                        <div class="channel-name">a.n. {{ $ch['account_name'] }}</div>
                                                    @endif
                                                </div>
                                                @if ($ch['account_number'] !== '')
                                                    <button type="button" class="channel-copy-btn" data-copy-text="{{ $ch['account_number'] }}" data-copy-label="Salin">Salin</button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif (! $qrisInfo['has_image'])
                                <div class="empty">
                                    <strong>Info QRIS &amp; rekening belum diatur.</strong>
                                    Owner/Admin dapat menambahkan nomor bank, e-wallet, dan QRIS di Pengaturan Sistem.
                                </div>
                            @endif

                            @if (! empty($paymentChannels) || $qrisInfo['has_image'])
                                <button type="button" class="btn btn-soft" style="height: 38px; width: 100%;" data-copy-text="{{ $paymentShareText }}" data-copy-label="Salin Semua Info Pembayaran">Salin Semua Info Pembayaran</button>
                            @endif

                            <div class="pay-transfer-note">
                                Setelah pelanggan scan QRIS / transfer, minta foto bukti bayar untuk diverifikasi Admin (tidak otomatis tercatat sebagai tunai).
                            </div>
                        </div>
                    </div>

                    <div class="sheet-foot">
                        <button type="submit" class="btn btn-pay" id="paySubmitBtn" style="height: 46px; width: 100%; font-size: 14px;">Simpan Pembayaran Tunai</button>
                        <button type="button" class="btn btn-soft" id="payTransferCloseBtn" style="height: 44px; width: 100%; font-size: 13.5px;" hidden>Tutup</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Bottom Sheet Modal: Notifikasi & EWS --}}
    <div class="sheet-backdrop" id="notifSheet" role="dialog" aria-modal="true" aria-labelledby="notifSheetTitle">
        <div class="sheet">
            <div class="sheet-head-wrap">
                <div class="sheet-handle" aria-hidden="true"></div>
                <div class="sheet-head">
                    <h3 id="notifSheetTitle">Notifikasi &amp; Peringatan Dini</h3>
                    <button type="button" class="sheet-close" id="notifSheetClose" aria-label="Tutup">&times;</button>
                </div>
            </div>
            <div class="sheet-body" style="padding-bottom: calc(20px + env(safe-area-inset-bottom));">
            @if ($canSeeBilling)
                <button type="button" class="notif-item" data-notif-filter="critical">
                    <div>
                        <div class="notif-item-title">Kritis &amp; Isolir ({{ $ewsCounts['critical'] }})</div>
                        <div class="notif-item-sub">Sudah isolir atau melewati masa tenggang {{ $graceDays }} hari</div>
                    </div>
                    <span class="status-pill st-danger">&rsaquo;</span>
                </button>
                <button type="button" class="notif-item" data-notif-filter="warning">
                    <div>
                        <div class="notif-item-title">Menunggak ({{ $ewsCounts['warning'] }})</div>
                        <div class="notif-item-sub">Telat bayar, masih dalam masa tenggang sebelum isolir</div>
                    </div>
                    <span class="status-pill st-warn">&rsaquo;</span>
                </button>
                <button type="button" class="notif-item" data-notif-filter="today">
                    <div>
                        <div class="notif-item-title">Jatuh Tempo Hari Ini ({{ $ewsCounts['today'] }})</div>
                        <div class="notif-item-sub">Prioritas kunjungan atau kirim pengingat WA hari ini</div>
                    </div>
                    <span class="status-pill st-warn">&rsaquo;</span>
                </button>
                <button type="button" class="notif-item" data-notif-filter="soon">
                    <div>
                        <div class="notif-item-title">Segera Jatuh Tempo H-3 ({{ $ewsCounts['soon'] }})</div>
                        <div class="notif-item-sub">Pengingat proaktif sebelum pelanggan terlambat</div>
                    </div>
                    <span class="status-pill st-info">&rsaquo;</span>
                </button>
            @else
                <button type="button" class="notif-item" data-notif-go="tiket">
                    <div>
                        <div class="notif-item-title">Tiket Darurat &amp; Tinggi ({{ $urgentTicketCount }})</div>
                        <div class="notif-item-sub">Perlu segera ditangani teknisi</div>
                    </div>
                    <span class="status-pill st-danger">&rsaquo;</span>
                </button>
                <button type="button" class="notif-item" data-notif-go="pasang">
                    <div>
                        <div class="notif-item-title">Jadwal Pasang Hari Ini ({{ $todayInstallCount }})</div>
                        <div class="notif-item-sub">Total terjadwal: {{ $installs->count() }} pemasangan</div>
                    </div>
                    <span class="status-pill st-ok">&rsaquo;</span>
                </button>
            @endif
            </div>
        </div>
    </div>

    {{-- Bottom Sheet: Ajukan Setoran Kas ke Owner / Admin --}}
    @if ($canSeeBilling)
        <div class="sheet-backdrop" id="depositSheet" role="dialog" aria-modal="true" aria-labelledby="depositSheetTitle">
            <div class="sheet">
                <div class="sheet-handle"></div>
                <div class="sheet-head">
                    <h3 id="depositSheetTitle">Setor Kas ke Owner / Admin</h3>
                    <button type="button" class="sheet-close" id="depositSheetClose" aria-label="Tutup">&times;</button>
                </div>
                <div class="sheet-body">
                    <form method="POST" action="{{ route('field.pwa.deposits') }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 12px;">
                        @csrf
                        <div style="font-size: 12px; color: var(--muted); background: var(--bg-soft, #f8fafc); border: 1px solid var(--line, #e2e8f0); border-radius: 10px; padding: 9px 11px;">
                            Sisa kas belum diajukan: <strong>{{ \App\Support\Money::formatRupiah($depositSummary['unsubmitted_cash']) }}</strong>
                        </div>
                        <div>
                            <label class="field-lbl" for="depositAmount">Nominal Setoran (Rp)</label>
                            <input
                                id="depositAmount"
                                type="number"
                                name="amount"
                                min="1"
                                required
                                value="{{ $depositSummary['unsubmitted_cash'] > 0 ? $depositSummary['unsubmitted_cash'] : '' }}"
                                placeholder="Masukkan nominal"
                                class="field-input"
                            />
                        </div>
                        <div>
                            <label class="field-lbl" for="depositMethod">Metode Penyerahan</label>
                            <select id="depositMethod" name="method" class="field-input">
                                <option value="cash">Tunai (Serah Terima Langsung)</option>
                                <option value="transfer">Transfer Bank / E-Wallet</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-lbl" for="depositProof">Foto Bukti (Opsional)</label>
                            <input id="depositProof" type="file" name="proof" accept="image/png,image/jpeg,image/webp" class="field-input" />
                        </div>
                        <div>
                            <label class="field-lbl" for="depositNotes">Catatan (Opsional)</label>
                            <textarea id="depositNotes" name="notes" rows="2" placeholder="Contoh: Setoran tagihan RT 01-03" class="field-input"></textarea>
                        </div>
                        <button type="submit" class="btn btn-pay" style="width: 100%; justify-content: center;">
                            Kirim Pengajuan Setoran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <textarea id="baseShareTextStore" hidden>{{ $paymentShareText }}</textarea>
    <x-tc-toast />
    <script src="{{ asset('js/tantricell-select.js') }}?v=4" defer></script>

    <script>
        (function () {
            const views = document.querySelectorAll('.view');
            const navTabs = document.querySelectorAll('.nav-tab');
            const sideNavItems = document.querySelectorAll('.side-nav-item[data-go]');

            function showView(name) {
                if (!document.querySelector('.view[data-view="' + name + '"]')) {
                    name = 'beranda';
                }
                views.forEach((v) => v.classList.toggle('is-active', v.dataset.view === name));
                navTabs.forEach((t) => {
                    const active = t.dataset.go === name
                        || (name === 'setoran' && t.dataset.go === 'beranda')
                        || (name === 'pelanggan' && t.dataset.go === 'beranda')
                        || (name === 'rute' && t.dataset.go === 'beranda')
                        || (name === 'rekening' && t.dataset.go === 'beranda')
                        || (name === 'riwayat' && t.dataset.go === 'beranda');
                    t.classList.toggle('is-active', active);
                });
                sideNavItems.forEach((s) => {
                    s.classList.toggle('is-active', s.dataset.go === name);
                });
                if (history.replaceState) {
                    history.replaceState(null, '', '#' + name);
                }
                window.scrollTo({ top: 0, behavior: 'auto' });
            }

            document.querySelectorAll('[data-go]').forEach((el) => {
                el.addEventListener('click', () => showView(el.dataset.go));
            });

            const initialHash = (window.location.hash || '').replace('#', '');
            if (initialHash) showView(initialHash);

            // Global Search langsung mengarahkan ke daftar Tagihan/Pelanggan/Tiket
            const globalSearch = document.getElementById('globalSearch');
            if (globalSearch) {
                globalSearch.addEventListener('input', function () {
                    const q = this.value.trim().toLowerCase();
                    if (q.length >= 1) {
                        const cur = document.querySelector('.view.is-active');
                        if (!cur || ['beranda', 'profil', 'setoran', 'daftar'].includes(cur.dataset.view)) {
                            showView(globalSearch.dataset.defaultView || 'tiket');
                        }
                    }
                    document.querySelectorAll('[data-search-item]').forEach((card) => {
                        const hay = card.getAttribute('data-search') || '';
                        card.hidden = q !== '' && !hay.includes(q);
                    });
                });
            }

            // Filter EWS, Tanggal Jatuh Tempo, Pencarian, Sort, & Live Total
            const ewsChips = document.querySelectorAll('[data-ews-filter]');
            const dueDaySelect = document.getElementById('dueDayFilter');
            const billSortSelect = document.getElementById('billSort');
            const billingGrid = document.getElementById('billingGrid');
            const billCards = Array.from(document.querySelectorAll('[data-bill-card]'));
            const visibleCountEl = document.getElementById('visibleBillCount');
            const visibleTotalEl = document.getElementById('visibleBillTotal');
            const filterEmptyEl = document.getElementById('billingFilterEmpty');
            let currentEws = 'all';

            function formatRp(num) {
                return 'Rp ' + Math.round(num).toLocaleString('id-ID');
            }

            function applyBillingFilters() {
                const q = (globalSearch ? globalSearch.value : '').trim().toLowerCase();
                const day = dueDaySelect ? dueDaySelect.value : '';
                const sortBy = billSortSelect ? billSortSelect.value : 'urgent';

                let count = 0;
                let total = 0;

                billCards.forEach((card) => {
                    const level = card.dataset.ews || 'normal';
                    const cardDay = card.dataset.dueDay || '';
                    const hay = card.dataset.search || '';
                    const matchEws = currentEws === 'all' || level === currentEws;
                    const matchDay = day === '' || cardDay === day;
                    const matchQ = q === '' || hay.includes(q);
                    const show = matchEws && matchDay && matchQ;
                    card.hidden = !show;
                    if (show) {
                        count++;
                        total += parseInt(card.dataset.amount || '0', 10) || 0;
                    }
                });

                if (billingGrid) {
                    const sorted = billCards.slice().sort((a, b) => {
                        if (sortBy === 'amount') {
                            return (parseInt(b.dataset.amount || '0', 10) - parseInt(a.dataset.amount || '0', 10));
                        }
                        if (sortBy === 'name') {
                            return (a.dataset.name || '').localeCompare(b.dataset.name || '', 'id');
                        }
                        return (parseInt(b.dataset.score || '0', 10) - parseInt(a.dataset.score || '0', 10))
                            || (parseInt(b.dataset.amount || '0', 10) - parseInt(a.dataset.amount || '0', 10));
                    });
                    sorted.forEach((el) => billingGrid.appendChild(el));
                }

                if (visibleCountEl) visibleCountEl.textContent = String(count);
                if (visibleTotalEl) visibleTotalEl.textContent = formatRp(total);
                if (filterEmptyEl) filterEmptyEl.hidden = count > 0 || billCards.length === 0;
            }

            function setEwsFilter(level) {
                currentEws = level;
                ewsChips.forEach((c) => c.classList.toggle('is-active', c.dataset.ewsFilter === level));
                applyBillingFilters();
            }

            ewsChips.forEach((chip) => {
                chip.addEventListener('click', () => setEwsFilter(chip.dataset.ewsFilter || 'all'));
            });
            if (dueDaySelect) dueDaySelect.addEventListener('change', applyBillingFilters);
            if (billSortSelect) billSortSelect.addEventListener('change', applyBillingFilters);
            if (globalSearch) globalSearch.addEventListener('input', applyBillingFilters);

            // Notifikasi Bottom Sheet
            const notifSheet = document.getElementById('notifSheet');
            const openNotifBtn = document.getElementById('openNotifBtn');
            const notifSheetClose = document.getElementById('notifSheetClose');
            if (openNotifBtn && notifSheet) {
                openNotifBtn.addEventListener('click', () => notifSheet.classList.add('is-open'));
            }
            if (notifSheetClose && notifSheet) {
                notifSheetClose.addEventListener('click', () => notifSheet.classList.remove('is-open'));
            }
            if (notifSheet) {
                notifSheet.addEventListener('click', (e) => {
                    if (e.target === notifSheet) notifSheet.classList.remove('is-open');
                });
            }

            // Deposit Bottom Sheet
            const depositSheet = document.getElementById('depositSheet');
            const openDepositBtn = document.getElementById('openDepositBtn');
            const depositSheetClose = document.getElementById('depositSheetClose');
            if (openDepositBtn && depositSheet) {
                openDepositBtn.addEventListener('click', () => depositSheet.classList.add('is-open'));
            }
            if (depositSheetClose && depositSheet) {
                depositSheetClose.addEventListener('click', () => depositSheet.classList.remove('is-open'));
            }
            if (depositSheet) {
                depositSheet.addEventListener('click', (e) => {
                    if (e.target === depositSheet) depositSheet.classList.remove('is-open');
                });
            }
            document.querySelectorAll('[data-notif-filter]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (notifSheet) notifSheet.classList.remove('is-open');
                    setEwsFilter(btn.dataset.notifFilter || 'all');
                    showView('tagihan');
                });
            });
            document.querySelectorAll('[data-notif-go]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (notifSheet) notifSheet.classList.remove('is-open');
                    showView(btn.dataset.notifGo || 'tiket');
                });
            });
            document.querySelectorAll('[data-open-ews-banner]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-ews-target') || 'soon';
                    setEwsFilter(target);
                    showView('tagihan');
                });
            });

            // Quick Cash Payment Modal (searchable customer picker, quick amounts, live preview)
            const paySheet = document.getElementById('paySheet');
            const paySheetClose = document.getElementById('paySheetClose');
            const paySheetForm = document.getElementById('paySheetForm');
            const payCust = document.getElementById('pay_customer_id');
            const payAmt = document.getElementById('pay_amount');
            const payNotes = document.getElementById('pay_notes');
            const payTitle = document.getElementById('paySheetTitle');
            const paySelectedCard = document.getElementById('paySelectedCard');
            const paySelectedName = document.getElementById('paySelectedName');
            const paySelectedMeta = document.getElementById('paySelectedMeta');
            const payPickerWrap = document.getElementById('payPickerWrap');
            const payChangeCustomer = document.getElementById('payChangeCustomer');
            const payCustomerSearch = document.getElementById('pay_customer_search');
            const payPickerItems = Array.from(document.querySelectorAll('[data-pick-customer]'));
            const payExactBtn = document.getElementById('payExactBtn');
            const payPreview = document.getElementById('payPreview');
            const paySubmitBtn = document.getElementById('paySubmitBtn');
            const payTransferCloseBtn = document.getElementById('payTransferCloseBtn');
            const payTabBtns = document.querySelectorAll('[data-pay-tab]');
            const payTabCash = document.getElementById('payTabCash');
            const payTabTransfer = document.getElementById('payTabTransfer');
            const transferDueBanner = document.getElementById('transferDueBanner');
            const transferCustLabel = document.getElementById('transferCustLabel');
            const transferAmtLabel = document.getElementById('transferAmtLabel');
            const transferSendWaBtn = document.getElementById('transferSendWaBtn');
            const baseShareTextEl = document.getElementById('baseShareTextStore');
            const baseShareText = baseShareTextEl ? baseShareTextEl.value : '';
            let selectedDue = 0;
            let selectedPhone = '';
            let selectedName = '';
            let selectedCode = '';

            function switchPayTab(mode) {
                const isTransfer = mode === 'transfer';
                payTabBtns.forEach((b) => {
                    const active = b.dataset.payTab === mode;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                if (payTabCash) payTabCash.hidden = isTransfer;
                if (payTabTransfer) payTabTransfer.hidden = !isTransfer;
                if (paySubmitBtn) paySubmitBtn.hidden = isTransfer;
                if (payTransferCloseBtn) payTransferCloseBtn.hidden = !isTransfer;
            }
            payTabBtns.forEach((btn) => {
                btn.addEventListener('click', () => switchPayTab(btn.dataset.payTab || 'cash'));
            });
            if (payTransferCloseBtn && paySheet) {
                payTransferCloseBtn.addEventListener('click', () => paySheet.classList.remove('is-open'));
            }

            function syncTransferBanner() {
                if (!transferDueBanner) return;
                if (!selectedName) {
                    transferDueBanner.hidden = true;
                    return;
                }
                const amt = parseInt(payAmt ? payAmt.value : '0', 10) || selectedDue || 0;
                transferDueBanner.hidden = false;
                if (transferCustLabel) transferCustLabel.textContent = selectedName + (selectedCode ? ' (' + selectedCode + ')' : '');
                if (transferAmtLabel) transferAmtLabel.textContent = amt > 0 ? formatRp(amt) : 'Sesuai tagihan';
                if (transferSendWaBtn) {
                    if (selectedPhone) {
                        const header = 'Halo ' + selectedName + (selectedCode ? ' (' + selectedCode + ')' : '') + ','
                            + (amt > 0 ? '\nTotal tagihan: ' + formatRp(amt) : '') + '\n\n';
                        transferSendWaBtn.href = 'https://wa.me/' + selectedPhone + '?text=' + encodeURIComponent(header + baseShareText);
                        transferSendWaBtn.hidden = false;
                    } else {
                        transferSendWaBtn.hidden = true;
                    }
                }
            }

            // HTTP-safe 1-tap copy helper (works on http://tantricell.test and HTTPS)
            function fallbackCopy(text) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                let ok = false;
                try { ok = document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
                return ok;
            }
            document.querySelectorAll('[data-copy-text]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const txt = btn.getAttribute('data-copy-text') || '';
                    const orig = btn.getAttribute('data-copy-label') || 'Salin';
                    if (!txt) return;
                    const done = () => {
                        btn.classList.add('is-copied');
                        btn.textContent = 'Tersalin';
                        setTimeout(() => {
                            btn.classList.remove('is-copied');
                            btn.textContent = orig;
                        }, 1600);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(txt).then(done).catch(() => { if (fallbackCopy(txt)) done(); });
                    } else if (fallbackCopy(txt)) {
                        done();
                    }
                });
            });

            function updatePayPreview() {
                if (!payPreview || !payCust) return;
                const amt = parseInt(payAmt ? payAmt.value : '0', 10) || 0;
                if (!payCust.value || amt <= 0) {
                    payPreview.hidden = true;
                    return;
                }
                payPreview.hidden = false;
                payPreview.classList.remove('is-paid', 'is-partial', 'is-credit');
                if (selectedDue <= 0) {
                    payPreview.classList.add('is-credit');
                    payPreview.textContent = 'Pelanggan sudah lunas - ' + formatRp(amt) + ' masuk saldo deposit.';
                } else if (amt === selectedDue) {
                    payPreview.classList.add('is-paid');
                    payPreview.textContent = 'Lunas seluruh tunggakan (' + formatRp(selectedDue) + ').';
                } else if (amt < selectedDue) {
                    payPreview.classList.add('is-partial');
                    payPreview.textContent = 'Bayar sebagian - sisa tunggakan: ' + formatRp(selectedDue - amt) + '.';
                } else {
                    payPreview.classList.add('is-credit');
                    payPreview.textContent = 'Lunas + kelebihan ' + formatRp(amt - selectedDue) + ' masuk saldo pelanggan.';
                }
            }

            function selectCustomerObj(item) {
                if (!item || !payCust) return;
                const id = item.dataset.id || '';
                const name = item.dataset.name || '-';
                const code = item.dataset.code || '';
                const pkg = item.dataset.package || '-';
                const status = item.dataset.status || '-';
                const due = parseInt(item.dataset.due || '0', 10) || 0;
                const invCnt = parseInt(item.dataset.invCount || '0', 10) || 0;

                payCust.value = id;
                selectedDue = due;
                selectedPhone = item.dataset.phone || '';
                selectedName = name;
                selectedCode = code;
                if (paySelectedName) paySelectedName.textContent = name + ' (' + code + ')';
                if (paySelectedMeta) {
                    paySelectedMeta.textContent = pkg + ' · ' + status + ' · ' + (due > 0 ? ('Tunggakan ' + formatRp(due) + ' (' + invCnt + ' tagihan)') : 'Tidak ada tunggakan');
                }
                if (paySelectedCard) paySelectedCard.hidden = false;
                if (payPickerWrap) payPickerWrap.hidden = true;
                if (payExactBtn) {
                    payExactBtn.hidden = due <= 0;
                    payExactBtn.textContent = 'Uang Pas (' + formatRp(due) + ')';
                }
                if (payAmt && due > 0) payAmt.value = String(due);
                if (payTitle) payTitle.textContent = 'Bayar: ' + name;
                updatePayPreview();
                syncTransferBanner();
            }

            function clearCustomerSelection() {
                if (payCust) payCust.value = '';
                selectedDue = 0;
                selectedPhone = '';
                selectedName = '';
                selectedCode = '';
                if (paySelectedCard) paySelectedCard.hidden = true;
                if (payPickerWrap) payPickerWrap.hidden = false;
                if (payExactBtn) payExactBtn.hidden = true;
                if (payTitle) payTitle.textContent = 'Catat Pembayaran Tunai';
                if (payCustomerSearch) {
                    payCustomerSearch.value = '';
                    payPickerItems.forEach((it) => { it.hidden = false; });
                }
                updatePayPreview();
                syncTransferBanner();
            }

            function openPaySheet(custId, custName, amount) {
                if (!paySheet) return;
                switchPayTab('cash');
                if (paySubmitBtn) {
                    paySubmitBtn.disabled = false;
                    paySubmitBtn.textContent = 'Simpan Pembayaran Tunai';
                }
                if (custId) {
                    const found = payPickerItems.find((it) => it.dataset.id === String(custId));
                    if (found) {
                        selectCustomerObj(found);
                        if (amount && payAmt) payAmt.value = String(amount);
                        updatePayPreview();
                    } else {
                        clearCustomerSelection();
                        if (payCust) payCust.value = String(custId);
                        if (payAmt) payAmt.value = amount ? String(amount) : '';
                        if (payTitle) payTitle.textContent = custName ? ('Bayar: ' + custName) : 'Catat Pembayaran Tunai';
                    }
                } else {
                    clearCustomerSelection();
                    if (payAmt) payAmt.value = '';
                    if (payNotes) payNotes.value = '';
                }
                paySheet.classList.add('is-open');
            }

            payPickerItems.forEach((item) => {
                item.addEventListener('click', () => selectCustomerObj(item));
            });
            if (payChangeCustomer) payChangeCustomer.addEventListener('click', clearCustomerSelection);
            if (payCustomerSearch) {
                payCustomerSearch.addEventListener('input', function () {
                    const q = this.value.trim().toLowerCase();
                    payPickerItems.forEach((it) => {
                        it.hidden = q !== '' && !(it.dataset.search || '').includes(q);
                    });
                });
            }
            if (payExactBtn) {
                payExactBtn.addEventListener('click', () => {
                    if (payAmt && selectedDue > 0) {
                        payAmt.value = String(selectedDue);
                        updatePayPreview();
                    }
                });
            }
            document.querySelectorAll('[data-quick-amt]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (payAmt) {
                        payAmt.value = btn.dataset.quickAmt || '';
                        updatePayPreview();
                    }
                });
            });
            document.querySelectorAll('[data-quick-note]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (payNotes) payNotes.value = btn.dataset.quickNote || '';
                });
            });
            if (payAmt) payAmt.addEventListener('input', () => { updatePayPreview(); syncTransferBanner(); });
            if (paySheetForm) {
                paySheetForm.addEventListener('submit', function (e) {
                    if (!payCust || !payCust.value) {
                        e.preventDefault();
                        alert('Silakan pilih pelanggan terlebih dahulu.');
                        return;
                    }
                    if (paySubmitBtn) {
                        paySubmitBtn.disabled = true;
                        paySubmitBtn.textContent = 'Menyimpan...';
                    }
                });
            }

            document.querySelectorAll('[data-pay-btn]').forEach((btn) => {
                btn.addEventListener('click', function () {
                    openPaySheet(this.dataset.customerId, this.dataset.customerName, this.dataset.amount);
                });
            });
            const quickPayTile = document.getElementById('quickPayTile');
            if (quickPayTile) {
                quickPayTile.addEventListener('click', () => openPaySheet('', '', ''));
            }
            document.querySelectorAll('[data-open-pay-empty]').forEach((btn) => {
                btn.addEventListener('click', () => openPaySheet('', '', ''));
            });
            if (paySheetClose) {
                paySheetClose.addEventListener('click', () => paySheet.classList.remove('is-open'));
            }
            if (paySheet) {
                paySheet.addEventListener('click', (e) => {
                    if (e.target === paySheet) paySheet.classList.remove('is-open');
                });
            }

            // GPS button with inline feedback
            const grabGpsBtn = document.getElementById('grabGpsBtn');
            const gpsStatus = document.getElementById('gpsStatus');
            if (grabGpsBtn) {
                grabGpsBtn.addEventListener('click', function () {
                    if (!navigator.geolocation) {
                        if (gpsStatus) {
                            gpsStatus.textContent = 'Browser tidak mendukung GPS.';
                            gpsStatus.className = 'gps-status is-err';
                        }
                        return;
                    }
                    grabGpsBtn.disabled = true;
                    grabGpsBtn.textContent = 'Membaca...';
                    if (gpsStatus) {
                        gpsStatus.textContent = 'Mencari koordinat akurat...';
                        gpsStatus.className = 'gps-status';
                    }
                    navigator.geolocation.getCurrentPosition(function (pos) {
                        const lat = document.getElementById('lead_lat');
                        const lng = document.getElementById('lead_lng');
                        if (lat) lat.value = pos.coords.latitude.toFixed(7);
                        if (lng) lng.value = pos.coords.longitude.toFixed(7);
                        if (gpsStatus) {
                            gpsStatus.textContent = 'Koordinat tersimpan.';
                            gpsStatus.className = 'gps-status is-ok';
                        }
                        grabGpsBtn.textContent = 'Ambil Ulang';
                        grabGpsBtn.disabled = false;
                    }, function () {
                        if (gpsStatus) {
                            gpsStatus.textContent = 'Gagal membaca lokasi GPS.';
                            gpsStatus.className = 'gps-status is-err';
                        }
                        grabGpsBtn.textContent = 'Ambil GPS';
                        grabGpsBtn.disabled = false;
                    }, { enableHighAccuracy: true, timeout: 10000 });
                });
            }

            // Package live monthly price preview on #daftar
            const leadPkgSelect = document.getElementById('lead_package_id');
            const leadPkgSummary = document.getElementById('leadPkgSummary');
            const leadPkgName = document.getElementById('leadPkgName');
            const leadPkgPrice = document.getElementById('leadPkgPrice');
            function syncLeadPkgPreview() {
                if (!leadPkgSelect || !leadPkgSummary) return;
                const opt = leadPkgSelect.options[leadPkgSelect.selectedIndex];
                const price = opt ? parseInt(opt.dataset.price || '0', 10) : 0;
                const speed = opt ? (opt.dataset.speed || '') : '';
                if (!opt || !opt.value || price <= 0) {
                    leadPkgSummary.hidden = true;
                    return;
                }
                leadPkgSummary.hidden = false;
                if (leadPkgName) leadPkgName.textContent = 'Estimasi iuran' + (speed ? ' (' + speed + ' Mbps)' : '');
                if (leadPkgPrice) leadPkgPrice.textContent = formatRp(price) + '/bulan';
            }
            if (leadPkgSelect) {
                leadPkgSelect.addEventListener('change', syncLeadPkgPreview);
                syncLeadPkgPreview();
            }

            // Anti double-submit on #daftar
            const leadRegisterForm = document.getElementById('leadRegisterForm');
            const leadSubmitBtn = document.getElementById('leadSubmitBtn');
            if (leadRegisterForm && leadSubmitBtn) {
                leadRegisterForm.addEventListener('submit', () => {
                    leadSubmitBtn.disabled = true;
                    leadSubmitBtn.textContent = 'Menyimpan...';
                });
            }

            // Filter chips on #setoran
            const setoranChips = document.querySelectorAll('[data-setoran-filter]');
            const receiptCards = Array.from(document.querySelectorAll('[data-receipt-card]'));
            const visibleReceiptCount = document.getElementById('visibleReceiptCount');
            const visibleReceiptTotal = document.getElementById('visibleReceiptTotal');
            const setoranFilterEmpty = document.getElementById('setoranFilterEmpty');
            function applySetoranFilter(scope) {
                let count = 0;
                let total = 0;
                receiptCards.forEach((card) => {
                    const show = scope === 'all'
                        || (scope === 'today' && card.dataset.isToday === '1')
                        || (scope === 'month' && card.dataset.isMonth === '1');
                    card.hidden = !show;
                    if (show) {
                        count++;
                        total += parseInt(card.dataset.amount || '0', 10) || 0;
                    }
                });
                if (visibleReceiptCount) visibleReceiptCount.textContent = String(count);
                if (visibleReceiptTotal) visibleReceiptTotal.textContent = formatRp(total);
                if (setoranFilterEmpty) setoranFilterEmpty.hidden = count > 0 || receiptCards.length === 0;
            }
            setoranChips.forEach((chip) => {
                chip.addEventListener('click', () => {
                    setoranChips.forEach((c) => c.classList.toggle('is-active', c === chip));
                    applySetoranFilter(chip.dataset.setoranFilter || 'all');
                });
            });

            // Filter chips on #pelanggan (synced with globalSearch)
            const custChips = document.querySelectorAll('[data-cust-filter]');
            const custCards = Array.from(document.querySelectorAll('[data-cust-card]'));
            const visibleCustCount = document.getElementById('visibleCustCount');
            const customerFilterEmpty = document.getElementById('customerFilterEmpty');
            let currentCustFilter = 'all';
            function applyCustomerFilter() {
                const q = (globalSearch ? globalSearch.value : '').trim().toLowerCase();
                let count = 0;
                custCards.forEach((card) => {
                    const status = card.dataset.custStatus || '';
                    const unpaid = card.dataset.custUnpaid === '1';
                    const hay = card.dataset.search || '';
                    const matchFilter = currentCustFilter === 'all'
                        || (currentCustFilter === 'active' && status === 'active')
                        || (currentCustFilter === 'isolated' && status === 'isolated')
                        || (currentCustFilter === 'unpaid' && unpaid);
                    const matchQ = q === '' || hay.includes(q);
                    const show = matchFilter && matchQ;
                    card.hidden = !show;
                    if (show) count++;
                });
                if (visibleCustCount) visibleCustCount.textContent = String(count);
                if (customerFilterEmpty) customerFilterEmpty.hidden = count > 0 || custCards.length === 0;
            }
            custChips.forEach((chip) => {
                chip.addEventListener('click', () => {
                    currentCustFilter = chip.dataset.custFilter || 'all';
                    custChips.forEach((c) => c.classList.toggle('is-active', c === chip));
                    applyCustomerFilter();
                });
            });
            if (globalSearch) globalSearch.addEventListener('input', applyCustomerFilter);

            // Profile popover dropdown (navbar avatar button)
            const profileMenuBtn = document.getElementById('profileMenuBtn');
            const profileMenu = document.getElementById('profileMenu');
            const profileMenuWrap = document.getElementById('profileMenuWrap');
            function closeProfileMenu() {
                if (!profileMenu || !profileMenuBtn) return;
                profileMenu.hidden = true;
                profileMenuBtn.setAttribute('aria-expanded', 'false');
            }
            function toggleProfileMenu() {
                if (!profileMenu || !profileMenuBtn) return;
                const willOpen = profileMenu.hidden;
                profileMenu.hidden = !willOpen;
                profileMenuBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            }
            if (profileMenuBtn && profileMenu) {
                profileMenuBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleProfileMenu();
                });
                document.addEventListener('click', (e) => {
                    if (profileMenuWrap && !profileMenuWrap.contains(e.target)) {
                        closeProfileMenu();
                    }
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') closeProfileMenu();
                });
                document.querySelectorAll('[data-close-profile-menu]').forEach((el) => {
                    el.addEventListener('click', closeProfileMenu);
                });
            }

            // Synced theme toggle (profile popover pill + #profil button)
            const profileThemeToggle = document.getElementById('profileThemeToggle');
            const profileThemePill = document.getElementById('profileThemePill');
            const toggle = document.getElementById('themeToggle');
            function syncThemeLabels() {
                const cur = document.documentElement.getAttribute('data-theme') || 'light';
                if (profileThemePill) profileThemePill.textContent = cur === 'dark' ? 'Gelap' : 'Terang';
                const metaTheme = document.querySelector('meta[name="theme-color"]');
                if (metaTheme) metaTheme.setAttribute('content', cur === 'dark' ? '#0f1115' : '#0c2f34');
            }
            function flipTheme() {
                const cur = document.documentElement.getAttribute('data-theme') || 'light';
                const next = cur === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('tc_pwa_theme', next); } catch (e) {}
                syncThemeLabels();
            }
            syncThemeLabels();
            if (toggle) toggle.addEventListener('click', flipTheme);
            if (profileThemeToggle) profileThemeToggle.addEventListener('click', flipTheme);

            // Adjust bottom sheet height smoothly when mobile virtual keyboard opens
            const paySheetPanel = document.getElementById('paySheetPanel');
            if (window.visualViewport && paySheetPanel) {
                window.visualViewport.addEventListener('resize', () => {
                    const maxH = Math.max(280, Math.round(window.visualViewport.height - 24));
                    paySheetPanel.style.maxHeight = maxH + 'px';
                });
            }

            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            }
        })();
    </script>
</body>
</html>
