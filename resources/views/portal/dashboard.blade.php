<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pelanggan - {{ $businessName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; padding: 14px; }
        .wrap { max-width: 820px; margin: 0 auto; display: grid; gap: 16px; }
        .header { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; border-radius: 14px; padding: 18px 20px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
        .header h1 { margin: 0; font-size: 18px; }
        .header .sub { font-size: 13px; opacity: 0.9; margin-top: 2px; }
        .btn-logout { background: rgba(255,255,255,0.2); color: #fff; border: 1px solid rgba(255,255,255,0.4); border-radius: 8px; padding: 7px 12px; font-size: 13px; cursor: pointer; }
        .card { background: #fff; border-radius: 14px; padding: 18px 20px; box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05); }
        .card h2 { margin: 0 0 10px; font-size: 15px; color: #0f172a; }
        .alert { padding: 10px 14px; border-radius: 10px; font-size: 13px; }
        .alert-ok { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
        .alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .info-box { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 12px; font-size: 13px; color: #0c4a6e; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-warn { background: #fef3c7; color: #92400e; }
        .badge-err { background: #fee2e2; color: #991b1b; }
        .badge-gray { background: #e2e8f0; color: #334155; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #f1f5f9; text-align: left; }
        .right { text-align: right; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; margin-bottom: 10px; background: #fff; }
        button.primary { background: #0284c7; color: #fff; border: none; border-radius: 9px; padding: 10px 16px; font-weight: 600; font-size: 14px; cursor: pointer; }
        .scroll { overflow-x: auto; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            .card { background: #1e293b; }
            .card h2, label { color: #e2e8f0; }
            th, td { border-bottom-color: #334155; }
            .info-box { background: rgba(2, 132, 199, 0.16); border-color: rgba(56, 189, 248, 0.4); color: #bae6fd; }
            input, select, textarea { background: #0f172a; border-color: #475569; color: #f8fafc; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tantricell-select.css') }}?v=1">
</head>
<body class="tc-standalone">
    <div class="wrap">
        <div class="header">
            <div>
                <h1>{{ $customer->name }} ({{ $customer->code }})</h1>
                <div class="sub">
                    Paket: {{ $customer->package?->name ?? '-' }} ·
                    Status: {{ $customer->status->label() }} ·
                    Saldo: {{ \App\Support\Money::formatRupiah($customer->credit_balance) }}
                </div>
            </div>
            <form method="POST" action="{{ route('portal.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Keluar</button>
            </form>
        </div>

        @if (session('status'))
            <div class="alert alert-ok">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-err">{{ $errors->first() }}</div>
        @endif

        {{-- Info Penagihan Door-to-Door & Rekening Transfer Manual --}}
        <div class="card">
            <h2>Cara Pembayaran (Tanpa Biaya Gateway)</h2>
            <div class="info-box">
                <div>{{ $doorToDoorNote }}</div>
                @if ($bankAccounts !== '')
                    <div style="margin-top: 8px; white-space: pre-line; background: #fff; border-radius: 8px; padding: 8px 10px; border: 1px solid #e2e8f0; color: #0f172a;">{{ $bankAccounts }}</div>
                @endif
            </div>
        </div>

        {{-- Tagihan Belum Lunas --}}
        <div class="card">
            <h2>Tagihan Belum Lunas ({{ $openInvoices->count() }})</h2>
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
                        @forelse ($openInvoices as $inv)
                            <tr>
                                <td><a href="{{ $inv->public_url }}" target="_blank" style="color: #0284c7; font-weight: 600;">{{ $inv->number }}</a></td>
                                <td>{{ $inv->period ?? '-' }}</td>
                                <td>{{ $inv->due_date?->translatedFormat('d M Y') }}</td>
                                <td class="right"><strong>{{ \App\Support\Money::formatRupiah($inv->remaining_amount) }}</strong></td>
                                <td>
                                    <span class="badge {{ $inv->is_overdue ? 'badge-err' : 'badge-warn' }}">
                                        {{ $inv->is_overdue ? 'Menunggak' : $inv->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align: center; color: #64748b;">Tidak ada tagihan yang belum lunas. Terima kasih!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Form Konfirmasi Transfer Manual --}}
        <div class="card">
            <h2>Konfirmasi Transfer Bank Manual</h2>
            <form method="POST" action="{{ route('portal.confirm-transfer') }}" enctype="multipart/form-data">
                @csrf
                <div class="grid-2">
                    <div>
                        <label for="invoice_id">Tagihan (opsional)</label>
                        <select id="invoice_id" name="invoice_id">
                            <option value="">-- Otomatis ke tagihan tertua --</option>
                            @foreach ($openInvoices as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->number }} ({{ \App\Support\Money::formatRupiah($inv->remaining_amount) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="amount">Nominal Transfer (Rp)</label>
                        <input id="amount" name="amount" type="number" min="1000" value="{{ old('amount', $openInvoices->first()?->remaining_amount ?? '') }}" required>
                    </div>
                    <div>
                        <label for="bank_name">Bank / E-Wallet Pengirim</label>
                        <input id="bank_name" name="bank_name" type="text" placeholder="Contoh: BCA / BRI / Mandiri" value="{{ old('bank_name') }}" required>
                    </div>
                    <div>
                        <label for="sender_name">Nama Pemilik Rekening Pengirim</label>
                        <input id="sender_name" name="sender_name" type="text" value="{{ old('sender_name', $customer->name) }}" required>
                    </div>
                </div>
                <label for="proof">Unggah Bukti Transfer (JPG/PNG/WEBP/PDF, maks. 4 MB)</label>
                <input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                <label for="note">Catatan (opsional)</label>
                <input id="note" name="note" type="text" value="{{ old('note') }}" placeholder="Mis. bayar 2 bulan">
                <button type="submit" class="primary">Kirim Bukti Transfer</button>
            </form>

            @if ($confirmations->isNotEmpty())
                <div class="scroll" style="margin-top: 14px;">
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
                                            <div style="font-size: 11px; color: #991b1b;">{{ $conf->rejection_reason }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Lapor Gangguan & Ajukan Ganti Paket --}}
        <div class="grid-2">
            <div class="card">
                <h2>Lapor Gangguan</h2>
                <form method="POST" action="{{ route('portal.report-issue') }}">
                    @csrf
                    <label for="category">Kategori</label>
                    <select id="category" name="category" required>
                        <option value="Koneksi Putus / LOS">Koneksi Putus / LOS</option>
                        <option value="Internet Lambat">Internet Lambat</option>
                        <option value="Router / Modem Bermasalah">Router / Modem Bermasalah</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                    <label for="description">Deskripsi Gangguan</label>
                    <textarea id="description" name="description" rows="3" placeholder="Ceritakan kendala yang dialami..." required></textarea>
                    <button type="submit" class="primary">Kirim Laporan</button>
                </form>
            </div>

            <div class="card">
                <h2>Ajukan Ganti Paket</h2>
                <form method="POST" action="{{ route('portal.request-package') }}">
                    @csrf
                    <label for="requested_package_id">Pilih Paket Baru</label>
                    <select id="requested_package_id" name="requested_package_id" required>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}" @disabled($pkg->id === $customer->package_id)>
                                {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps - {{ \App\Support\Money::formatRupiah($pkg->price) }})
                                {{ $pkg->id === $customer->package_id ? '— Paket saat ini' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <label for="pkg_note">Catatan (opsional)</label>
                    <textarea id="pkg_note" name="note" rows="3" placeholder="Mulai bulan depan..."></textarea>
                    <button type="submit" class="primary">Ajukan Perubahan</button>
                </form>
            </div>
        </div>

        {{-- Riwayat Pembayaran --}}
        <div class="card">
            <h2>Riwayat Pembayaran</h2>
            <div class="scroll">
                <table>
                    <thead>
                        <tr><th>No. Kwitansi</th><th>Tanggal</th><th>Metode</th><th class="right">Nominal</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $pay)
                            <tr>
                                <td>{{ $pay->receipt_number }}</td>
                                <td>{{ $pay->paid_at?->format('d M Y H:i') }}</td>
                                <td>{{ $pay->method?->label() }}</td>
                                <td class="right">{{ \App\Support\Money::formatRupiah($pay->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align: center; color: #64748b;">Belum ada riwayat pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Riwayat Tiket & Pengajuan Paket --}}
        <div class="card">
            <h2>Status Tiket &amp; Pengajuan Paket</h2>
            <div class="scroll">
                <table>
                    <thead><tr><th>Jenis</th><th>Keterangan</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($tickets as $t)
                            <tr>
                                <td>Tiket {{ $t->code }}</td>
                                <td>{{ $t->category }} — {{ \Illuminate\Support\Str::limit($t->description, 60) }}</td>
                                <td><span class="badge badge-gray">{{ $t->status->label() }}</span></td>
                            </tr>
                        @endforeach
                        @foreach ($packageRequests as $pr)
                            <tr>
                                <td>Ganti Paket</td>
                                <td>{{ $pr->currentPackage?->name ?? '-' }} → {{ $pr->requestedPackage?->name ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ match($pr->status) { 'approved' => 'badge-ok', 'rejected' => 'badge-err', default => 'badge-warn' } }}">
                                        {{ $pr->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        @if ($tickets->isEmpty() && $packageRequests->isEmpty())
                            <tr><td colspan="3" style="text-align: center; color: #64748b;">Belum ada tiket gangguan atau pengajuan ganti paket.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="{{ asset('js/tantricell-select.js') }}?v=2" defer></script>
</body>
</html>
