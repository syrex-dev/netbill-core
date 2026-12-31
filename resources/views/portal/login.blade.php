<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal Pelanggan - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .card { width: 100%; max-width: 420px; background: #fff; border-radius: 16px; box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08); overflow: hidden; }
        .top { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; padding: 24px; }
        .top h1 { margin: 0; font-size: 20px; }
        .top p { margin: 6px 0 0; font-size: 13px; opacity: 0.92; }
        .body { padding: 24px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155; }
        input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 15px; margin-bottom: 12px; }
        input:focus { outline: none; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15); }
        button { width: 100%; padding: 11px 16px; border: none; border-radius: 10px; background: #0284c7; color: #fff; font-weight: 600; font-size: 14px; cursor: pointer; }
        button.secondary { background: #e2e8f0; color: #1e293b; margin-top: 8px; }
        .alert { padding: 10px 12px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; }
        .alert-info { background: #f0f9ff; border: 1px solid #bae6fd; color: #075985; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .divider { border-top: 1px solid #e2e8f0; margin: 18px 0; }
        .foot { font-size: 12px; color: #64748b; text-align: center; padding: 0 24px 20px; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            .card { background: #1e293b; }
            label { color: #cbd5e1; }
            input { background: #0f172a; border-color: #475569; color: #f8fafc; }
            .divider { border-top-color: #334155; }
            .foot { color: #94a3b8; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="top">
            <h1>Portal Pelanggan {{ $businessName }}</h1>
            <p>Cek tagihan, konfirmasi transfer manual, lapor gangguan, dan ajukan ganti paket.</p>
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
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $phone) }}" placeholder="081234567890" required>
                <button type="submit">{{ $otpRequested ? 'Kirim Ulang Kode OTP' : 'Kirim Kode OTP ke WhatsApp' }}</button>
            </form>

            @if ($otpRequested)
                <div class="divider"></div>
                <form method="POST" action="{{ route('portal.verify-otp') }}">
                    @csrf
                    <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
                    <label for="code">Masukkan 6 Digit Kode OTP</label>
                    <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="123456" required autocomplete="one-time-code">
                    <button type="submit">Verifikasi &amp; Masuk</button>
                </form>
            @endif
        </div>

        <div class="foot">
            Tidak memerlukan password. Pembayaran dilakukan melalui tim penagihan (door-to-door) atau transfer manual.
        </div>
    </div>
</body>
</html>
