<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal Pelanggan - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background:
                radial-gradient(850px 480px at 12% 10%, rgba(14, 165, 233, 0.2), transparent 65%),
                radial-gradient(700px 420px at 90% 90%, rgba(2, 132, 199, 0.14), transparent 65%),
                #f1f5f9;
            color: #0f172a;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }
        .card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 24px 60px -18px rgba(15, 23, 42, 0.2), 0 4px 18px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .top {
            position: relative;
            background:
                radial-gradient(circle at 20% 20%, rgba(56, 189, 248, 0.35), transparent 50%),
                linear-gradient(145deg, #0c4a6e 0%, #0369a1 55%, #0f172a 100%);
            color: #ffffff;
            padding: 28px 26px 24px;
            overflow: hidden;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }
        .logo {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.26);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .logo svg { width: 20px; height: 20px; color: #e0f2fe; }
        .top h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.02em; }
        .top p { margin: 6px 0 0; font-size: 13px; line-height: 1.5; color: rgba(224, 242, 254, 0.9); }
        .body { padding: 24px 26px 20px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155; }
        input {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            font-size: 15px;
            background: #f8fafc;
            color: #0f172a;
            margin-bottom: 14px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        input:focus {
            outline: none;
            background: #ffffff;
            border-color: #0284c7;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15);
        }
        input.otp-input {
            text-align: center;
            letter-spacing: 0.35em;
            font-size: 20px;
            font-weight: 700;
        }
        button {
            width: 100%;
            padding: 12px 16px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 10px 22px -8px rgba(2, 132, 199, 0.65);
            transition: transform 0.12s ease, filter 0.15s ease;
        }
        button:hover { filter: brightness(1.06); transform: translateY(-1px); }
        .alert { padding: 11px 13px; border-radius: 11px; font-size: 13px; margin-bottom: 14px; line-height: 1.45; }
        .alert-info { background: #f0f9ff; border: 1px solid #bae6fd; color: #075985; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .divider { border-top: 1px solid #e2e8f0; margin: 18px 0; }
        .links {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            font-size: 12px;
        }
        .links a { color: #0284c7; text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; }
        .foot { font-size: 12px; color: #64748b; text-align: center; padding: 0 26px 22px; line-height: 1.5; }
        @media (prefers-color-scheme: dark) {
            body {
                background:
                    radial-gradient(850px 480px at 12% 10%, rgba(14, 165, 233, 0.16), transparent 65%),
                    #0b1120;
                color: #f1f5f9;
            }
            .card { background: #111827; border-color: #1e293b; box-shadow: 0 28px 64px -16px rgba(0, 0, 0, 0.65); }
            label { color: #cbd5e1; }
            input { background: #0f172a; border-color: #334155; color: #f8fafc; }
            input:focus { background: #0f172a; border-color: #38bdf8; }
            .divider, .links { border-top-color: #1e293b; }
            .links a { color: #7dd3fc; }
            .foot { color: #94a3b8; }
            .alert-info { background: rgba(2, 132, 199, 0.15); border-color: rgba(56, 189, 248, 0.35); color: #bae6fd; }
            .alert-error { background: rgba(220, 38, 38, 0.15); border-color: rgba(248, 113, 113, 0.35); color: #fecaca; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="top">
            <div class="brand">
                <span class="logo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12.55a11 11 0 0 1 14.08 0" />
                        <path d="M1.42 9a16 16 0 0 1 21.16 0" />
                        <path d="M8.53 16.11a6 6 0 0 1 6.95 0" />
                        <circle cx="12" cy="20" r="1" fill="currentColor" />
                    </svg>
                </span>
                <span style="font-size: 13px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #bae6fd;">{{ $businessName }}</span>
            </div>
            <h1>Portal Pelanggan</h1>
            <p>Cek tagihan, konfirmasi transfer manual, lapor gangguan, dan ajukan ganti paket dengan cepat.</p>
        </div>

        <div class="body">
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
                <label for="phone">Nomor WhatsApp Terdaftar</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $phone) }}" placeholder="081234567890" required autocomplete="tel">
                <button type="submit">{{ $otpRequested ? 'Kirim Ulang Kode OTP' : 'Kirim Kode OTP ke WhatsApp' }}</button>
            </form>

            @if ($otpRequested)
                <div class="divider"></div>
                <form method="POST" action="{{ route('portal.verify-otp') }}">
                    @csrf
                    <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
                    <label for="code">Masukkan 6 Digit Kode OTP</label>
                    <input id="code" class="otp-input" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="••••••" required autocomplete="one-time-code">
                    <button type="submit">Verifikasi &amp; Masuk</button>
                </form>
            @endif

            <div class="links">
                <a href="{{ route('public.register') }}">Daftar Pasang Baru</a>
                <a href="{{ url('/admin/login') }}">Login Staf &rarr;</a>
            </div>
        </div>

        <div class="foot">
            Tanpa password. Pembayaran melalui tim penagihan (door-to-door) atau transfer manual resmi.
        </div>
    </div>
</body>
</html>
