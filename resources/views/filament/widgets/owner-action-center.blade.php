<x-filament-widgets::widget>
    <div class="tc-owner-center-grid">
        {{-- 1. Konfirmasi Transfer Masuk --}}
        <section class="tc-oc-card">
            <div class="tc-oc-head">
                <h3 class="tc-oc-title">Konfirmasi Transfer Masuk</h3>
                <a href="/admin/payment-confirmations" class="tc-oc-link">Semua &rsaquo;</a>
            </div>
            <div class="tc-oc-list">
                @forelse ($pendingConfirmations as $conf)
                    <a href="/admin/payment-confirmations" class="tc-oc-row">
                        <div class="tc-oc-main">
                            <div class="tc-oc-name">{{ $conf->customer?->name ?? $conf->sender_name }}</div>
                            <div class="tc-oc-sub">{{ $conf->bank_name }} &middot; {{ $conf->created_at?->diffForHumans() }}</div>
                        </div>
                        <div class="tc-oc-amt is-warn">{{ \App\Support\Money::formatRupiah((int) $conf->amount) }}</div>
                    </a>
                @empty
                    <div class="tc-oc-empty">Tidak ada bukti transfer yang menunggu verifikasi.</div>
                @endforelse
            </div>
        </section>

        {{-- 2. Setoran Kolektor (Desktop detailed view only) --}}
        <section class="tc-oc-card tc-desktop-only-card">
            <div class="tc-oc-head">
                <h3 class="tc-oc-title">Setoran Kolektor ({{ $monthLabel }})</h3>
                <a href="/admin/commissions" class="tc-oc-link">Laporan &rsaquo;</a>
            </div>
            <div class="tc-oc-list">
                @forelse ($collectorRows as $row)
                    <a href="/admin/commissions" class="tc-oc-row">
                        <div class="tc-oc-main">
                            <div class="tc-oc-name">{{ $row['name'] }}</div>
                            <div class="tc-oc-sub">
                                Hari ini: {{ \App\Support\Money::formatRupiah($row['today_total']) }} ({{ $row['today_count'] }})
                            </div>
                        </div>
                        <div class="tc-oc-right">
                            <div class="tc-oc-amt">{{ \App\Support\Money::formatRupiah($row['month_total']) }}</div>
                            <div class="tc-oc-sub">{{ $row['month_count'] }} trx</div>
                        </div>
                    </a>
                @empty
                    <div class="tc-oc-empty">Belum ada akun kolektor aktif.</div>
                @endforelse
            </div>
        </section>

        {{-- 3. Tunggakan Terbesar (Desktop detailed view only) --}}
        <section class="tc-oc-card tc-desktop-only-card">
            <div class="tc-oc-head">
                <h3 class="tc-oc-title">Tunggakan Terbesar</h3>
                <a href="/admin/invoices" class="tc-oc-link">Tagihan &rsaquo;</a>
            </div>
            <div class="tc-oc-list">
                @forelse ($topDebtors as $d)
                    <a href="/admin/customers/{{ $d['id'] }}/edit" class="tc-oc-row">
                        <div class="tc-oc-main">
                            <div class="tc-oc-name">
                                {{ $d['name'] }}
                                @if ($d['is_isolated'])
                                    <span class="tc-oc-dot is-danger">Isolir</span>
                                @endif
                            </div>
                            <div class="tc-oc-sub">{{ $d['code'] }} &middot; {{ $d['area'] }} &middot; {{ $d['inv_count'] }} tagihan</div>
                        </div>
                        <div class="tc-oc-amt is-danger">{{ \App\Support\Money::formatRupiah($d['total_due']) }}</div>
                    </a>
                @empty
                    <div class="tc-oc-empty">Semua pelanggan sudah lunas.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-widgets::widget>
