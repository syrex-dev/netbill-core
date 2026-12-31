<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0284c7">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Mode Lapangan - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; color: #f8fafc; padding-bottom: 64px; }
        header { background: #0284c7; padding: 14px 16px; position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; font-size: 16px; }
        header a { color: #e0f2fe; font-size: 12px; text-decoration: none; font-weight: 600; }
        main { padding: 12px; display: grid; gap: 12px; max-width: 640px; margin: 0 auto; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 12px 14px; }
        .card h2 { margin: 0 0 8px; font-size: 14px; color: #38bdf8; }
        .item { border-top: 1px solid #334155; padding: 10px 0; font-size: 13px; }
        .item:first-of-type { border-top: none; padding-top: 2px; }
        .muted { color: #94a3b8; font-size: 12px; }
        .btn-row { display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 6px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration: none; }
        .btn-sky { background: #0284c7; color: #fff; }
        .btn-green { background: #16a34a; color: #fff; }
        .btn-slate { background: #334155; color: #f8fafc; }
        nav.bottom { position: fixed; bottom: 0; left: 0; right: 0; background: #1e293b; border-top: 1px solid #334155; display: flex; justify-content: space-around; padding: 10px 0; }
        nav.bottom a { color: #e2e8f0; font-size: 12px; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>{{ $businessName }} · Lapangan</h1>
            <div style="font-size: 11px; opacity: 0.9;">{{ $user->name }}</div>
        </div>
        <a href="/admin">Panel Admin</a>
    </header>

    <main>
        <section class="card" id="tagihan">
            <h2>Tagihan Door-to-Door ({{ $unpaidCustomers->count() }})</h2>
            @forelse ($unpaidCustomers as $cust)
                @php $due = (int) $cust->invoices->sum(fn ($i) => $i->remaining_amount); @endphp
                <div class="item">
                    <div><strong>{{ $cust->name }}</strong> <span class="muted">({{ $cust->code }})</span></div>
                    <div class="muted">{{ $cust->area?->name ?? '-' }} · {{ $cust->address }}</div>
                    <div style="margin-top: 4px; font-weight: 700; color: #fbbf24;">Tunggakan: {{ \App\Support\Money::formatRupiah($due) }}</div>
                    <div class="btn-row">
                        <a class="btn btn-green" href="https://wa.me/{{ $cust->phone }}" target="_blank">WhatsApp</a>
                        @if ($cust->latitude && $cust->longitude)
                            <a class="btn btn-slate" href="https://maps.google.com/?q={{ $cust->latitude }},{{ $cust->longitude }}" target="_blank">Peta</a>
                        @endif
                        <a class="btn btn-sky" href="/admin/payments/create?customer_id={{ $cust->id }}">Catat Bayar</a>
                    </div>
                </div>
            @empty
                <div class="muted">Tidak ada tagihan belum lunas pada wilayah tugas Anda.</div>
            @endforelse
        </section>

        <section class="card" id="tiket">
            <h2>Tiket Gangguan Aktif ({{ $tickets->count() }})</h2>
            @forelse ($tickets as $t)
                <div class="item">
                    <div><strong>{{ $t->code }}</strong> · {{ $t->customer?->name ?? '-' }}</div>
                    <div class="muted">{{ $t->category }} — {{ $t->description }}</div>
                    <div class="btn-row">
                        @if ($t->customer?->phone)
                            <a class="btn btn-green" href="https://wa.me/{{ $t->customer->phone }}" target="_blank">WhatsApp</a>
                        @endif
                        <a class="btn btn-sky" href="/admin/tickets/{{ $t->id }}/edit">Tindak Lanjut</a>
                    </div>
                </div>
            @empty
                <div class="muted">Tidak ada tiket gangguan aktif.</div>
            @endforelse
        </section>

        <section class="card" id="pasang">
            <h2>Jadwal Pemasangan Baru ({{ $installs->count() }})</h2>
            @forelse ($installs as $lead)
                <div class="item">
                    <div><strong>{{ $lead->name }}</strong> · {{ $lead->package?->name ?? '-' }}</div>
                    <div class="muted">{{ $lead->scheduled_at?->format('d M Y H:i') ?? 'Belum ditentukan' }} · {{ $lead->address }}</div>
                    <div class="btn-row">
                        <a class="btn btn-green" href="https://wa.me/{{ $lead->phone }}" target="_blank">WhatsApp</a>
                        @if ($lead->latitude && $lead->longitude)
                            <a class="btn btn-slate" href="https://maps.google.com/?q={{ $lead->latitude }},{{ $lead->longitude }}" target="_blank">Peta</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="muted">Tidak ada jadwal pemasangan saat ini.</div>
            @endforelse
        </section>
    </main>

    <nav class="bottom">
        <a href="#tagihan">Tagihan</a>
        <a href="#tiket">Tiket</a>
        <a href="#pasang">Pasang</a>
        <a href="/admin">Admin</a>
    </nav>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
    </script>
</body>
</html>
