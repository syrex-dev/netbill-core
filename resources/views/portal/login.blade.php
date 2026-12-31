<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pelanggan - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .card {
            width: 100%;
            max-width: 392px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 28px 26px 22px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 22px;
        }
        .mark {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            background: #0f172a;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: -0.04em;
        }
        .brand-name { font-size: 15px; font-weight: 700; letter-spacing: -0.02em; }
        h1 { margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -0.025em; }
        .sub { margin: 4px 0 20px; font-size: 13px; line-height: 1.5; color: #64748b; }
        label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px; color: #0f172a; }
        input {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background: #ffffff;
            color: #0f172a;
            margin-bottom: 12px;
        }
        input:focus { outline: none; border-color: #0369a1; box-shadow: 0 0 0 1px #0369a1; }
        input.otp-input { text-align: center; letter-spacing: 0.35em; font-size: 18px; font-weight: 700; }
        button {
            width: 100%;
            padding: 10px 14px;
            border: none;
            border-radius: 8px;
            background: #0369a1;
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
        }
        button:hover { background: #075985; }
        .alert { padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; line-height: 1.45; }
        .alert-info { background: #f0f9ff; border: 1px solid #bae6fd; color: #075985; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .divider { border-top: 1px solid #e2e8f0; margin: 18px 0; }
        .foot {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            font-size: 12px;
        }
        .foot a { color: #64748b; text-decoration: none; font-weight: 500; }
        .foot a:hover { color: #0f172a; text-decoration: underline; }
        .copy { margin-top: 16px; font-size: 12px; color: #64748b; text-align: center; }
        @media (prefers-color-scheme: dark) {
            body { background: #0a0c10; color: #f1f5f9; }
            .card { background: #11141a; border-color: #232833; box-shadow: none; }
            .mark { background: #f1f5f9; color: #0a0c10; }
            .sub, .foot a, .copy { color: #8b95a7; }
            .foot a:hover { color: #f1f5f9; }
            label { color: #f1f5f9; }
            input { background: #11141a; border-color: #323947; color: #f1f5f9; }
            input:focus { border-color: #0284c7; box-shadow: 0 0 0 1px #0284c7; }
            button { background: #0284c7; }
            button:hover { background: #0369a1; }
            .divider, .foot { border-top-color: #232833; }
            .alert-info { background: #0c2336; border-color: #1e4b6b; color: #bae6fd; }
            .alert-error { background: #2c1215; border-color: #5c2229; color: #fecaca; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <span class="mark" aria-hidden="true">TC</span>
            <span class="brand-name">{{ $businessName }}</span>
        </div>

        <h1>Portal Pelanggan</h1>
        <p class="sub">Masuk dengan nomor WhatsApp terdaftar untuk cek tagihan, konfirmasi transfer, dan lapor gangguan.</p>

        @if (session('status'))
            <div class="alert alert-info">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('portal.request-otp') }}">
            @csrf
            <label for="phone">Nomor WhatsApp</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $phone) }}" placeholder="081234567890" required autocomplete="tel">
            <button type="submit">{{ $otpRequested ? 'Kirim Ulang Kode OTP' : 'Kirim Kode OTP' }}</button>
        </form>

        @if ($otpRequested)
            <div class="divider"></div>
            @if (! empty($isSimulation) && ! empty($devOtp))
                <div class="alert alert-info">
                    Simulasi lokal (WAHA fake) — kode OTP: <strong style="font-family: ui-monospace, monospace; letter-spacing: 0.12em;">{{ $devOtp }}</strong>
                </div>
            @elseif (! empty($isSimulation))
                <div class="alert alert-error">
                    Simulasi lokal: nomor ini belum terdaftar sebagai pelanggan aktif/isolir (contoh demo: <code>081234560001</code>).
                </div>
            @endif
            <form method="POST" action="{{ route('portal.verify-otp') }}">
                @csrf
                <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
                <label for="code">Kode OTP (6 digit)</label>
                <input id="code" class="otp-input" name="code" type="text" inputmode="numeric" maxlength="6" value="{{ ! empty($isSimulation) ? ($devOtp ?? '') : '' }}" placeholder="123456" required autocomplete="one-time-code">
                <button type="submit">Verifikasi &amp; Masuk</button>
            </form>
        @endif

        <div class="foot">
            <a href="{{ route('public.register') }}">Daftar Pasang Baru</a>
            <a href="{{ url('/admin/login') }}">Login Staf</a>
        </div>
    </div>

    <div class="copy">&copy; {{ date('Y') }} {{ $businessName }}</div>
</body>
</html>
