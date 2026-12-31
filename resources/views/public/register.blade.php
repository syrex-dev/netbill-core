<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pasang Baru - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; padding: 16px; }
        .card { max-width: 540px; margin: 12px auto; background: #fff; border-radius: 16px; box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08); overflow: hidden; }
        .top { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; padding: 22px 24px; }
        .top h1 { margin: 0; font-size: 20px; }
        .top p { margin: 6px 0 0; font-size: 13px; opacity: 0.92; }
        .body { padding: 22px 24px; }
        label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px; }
        input, select, textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; margin-bottom: 12px; background: #fff; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        button { width: 100%; padding: 12px; border: none; border-radius: 10px; background: #0284c7; color: #fff; font-weight: 700; font-size: 14px; cursor: pointer; }
        button.ghost { background: #e2e8f0; color: #1e293b; font-weight: 600; margin-bottom: 12px; padding: 8px; font-size: 13px; }
        .alert { padding: 11px 13px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; }
        .ok { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            .card { background: #1e293b; }
            label { color: #cbd5e1; }
            input, select, textarea { background: #0f172a; border-color: #475569; color: #f8fafc; }
            button.ghost { background: #334155; color: #f1f5f9; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tantricell-select.css') }}?v=1">
</head>
<body class="tc-standalone">
    <div class="card">
        <div class="top">
            <h1>Daftar Pasang WiFi {{ $businessName }}</h1>
            <p>Isi formulir singkat ini, tim kami akan menjadwalkan survei &amp; pemasangan.</p>
        </div>

        <div class="body">
            @if (session('status'))
                <div class="alert ok">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert err">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('public.register.store') }}">
                @csrf
                <label for="name">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required>

                <label for="phone">Nomor WhatsApp Aktif</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="081234567890" required>

                <label for="area_id">Wilayah (opsional)</label>
                <select id="area_id" name="area_id">
                    <option value="">-- Pilih wilayah --</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id') == $area->id)>{{ $area->display_name }}</option>
                    @endforeach
                </select>

                <label for="package_id">Pilihan Paket</label>
                <select id="package_id" name="package_id">
                    <option value="">-- Pilih paket --</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected(old('package_id') == $pkg->id)>
                            {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps - {{ \App\Support\Money::formatRupiah($pkg->price) }}/bln)
                        </option>
                    @endforeach
                </select>

                <label for="address">Alamat Pemasangan Lengkap</label>
                <textarea id="address" name="address" rows="3" required>{{ old('address') }}</textarea>

                <div class="row">
                    <div>
                        <label for="latitude">Latitude (opsional)</label>
                        <input id="latitude" name="latitude" type="text" value="{{ old('latitude') }}" placeholder="-6.200000">
                    </div>
                    <div>
                        <label for="longitude">Longitude (opsional)</label>
                        <input id="longitude" name="longitude" type="text" value="{{ old('longitude') }}" placeholder="106.816666">
                    </div>
                </div>
                <button type="button" class="ghost" onclick="grabLocation()">Ambil Titik Lokasi GPS Otomatis</button>

                <label for="notes">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" placeholder="Patokan rumah / waktu luang survei">{{ old('notes') }}</textarea>

                <button type="submit">Kirim Pendaftaran</button>
            </form>
        </div>
    </div>

    <script>
        function grabLocation() {
            if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
            navigator.geolocation.getCurrentPosition(function (pos) {
                document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
                document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
            }, function () {
                alert('Gagal membaca lokasi GPS.');
            });
        }
    </script>
    <script src="{{ asset('js/tantricell-select.js') }}?v=2" defer></script>
</body>
</html>
