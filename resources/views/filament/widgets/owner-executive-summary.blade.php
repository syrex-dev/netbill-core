<x-filament-widgets::widget>
    <div class="tc-exec-wrap">
        <div class="tc-exec-head">
            <div class="tc-exec-title-block">
                <div class="tc-exec-title-row">
                    <h2 class="tc-exec-title">Ringkasan {{ $roleLabel }}</h2>
                    <span class="tc-exec-period">{{ $monthLabel }}</span>
                </div>
                <div class="tc-exec-sys-row">
                    <span class="tc-sys-dot {{ $waConnected ? 'is-ok' : 'is-muted' }}">
                        WA: {{ $waConnected ? 'Terhubung' : 'Terputus' }}
                    </span>
                    <span class="tc-sys-sep">&middot;</span>
                    <span class="tc-sys-dot {{ $simulationMode ? 'is-info' : ($routerOnline > 0 ? 'is-ok' : 'is-warn') }}">
                        Router: {{ $simulationMode ? 'Mode Simulasi' : "{$routerOnline}/{$routerCount} Online" }}
                    </span>
                </div>
            </div>

            <div class="tc-exec-actions" role="navigation" aria-label="Aksi cepat pemilik desktop">
                <a href="/admin/payment-confirmations" class="tc-qa-btn {{ $pendingTransfers > 0 ? 'is-primary' : '' }}">
                    <span>Verifikasi Transfer</span>
                    @if ($pendingTransfers > 0)
                        <span class="tc-qa-badge">{{ $pendingTransfers }}</span>
                    @endif
                </a>
                <a href="/admin/invoices" class="tc-qa-btn">Tagihan</a>
                @if ($canReports)
                    <a href="/admin/reports" class="tc-qa-btn">Laporan</a>
                @endif
                @if ($canSettings)
                    <a href="/admin/settings" class="tc-qa-btn">QRIS &amp; Rekening</a>
                @endif
                @if ($canRouters)
                    <a href="/admin/router-monitoring" class="tc-qa-btn">Router</a>
                @endif
                <a href="/lapangan" class="tc-qa-btn">Mode Lapangan</a>
            </div>
        </div>

        {{-- Mobile-only: 6 big thumb-friendly quick actions for urgent Owner checks --}}
        <div class="tc-mobile-qa-grid" role="navigation" aria-label="Aksi cepat darurat mobile">
            <a href="/admin/payment-confirmations" class="tc-mqa-btn {{ $pendingTransfers > 0 ? 'is-alert' : '' }}">
                <span class="tc-mqa-top">
                    <span class="tc-mqa-title">Transfer</span>
                    @if ($pendingTransfers > 0)
                        <span class="tc-qa-badge">{{ $pendingTransfers }}</span>
                    @endif
                </span>
                <span class="tc-mqa-sub">Verifikasi bukti</span>
            </a>
            <a href="/admin/tickets" class="tc-mqa-btn {{ $activeTickets > 0 ? 'is-danger' : '' }}">
                <span class="tc-mqa-top">
                    <span class="tc-mqa-title">Tiket</span>
                    @if ($activeTickets > 0)
                        <span class="tc-qa-badge">{{ $activeTickets }}</span>
                    @endif
                </span>
                <span class="tc-mqa-sub">Gangguan aktif</span>
            </a>
            @if ($canRouters)
                <a href="/admin/router-monitoring" class="tc-mqa-btn">
                    <span class="tc-mqa-top">
                        <span class="tc-mqa-title">Router</span>
                    </span>
                    <span class="tc-mqa-sub">{{ $simulationMode ? 'Mode simulasi' : "{$routerOnline}/{$routerCount} online" }}</span>
                </a>
            @endif
            <a href="/admin/whatsapp-connection" class="tc-mqa-btn">
                <span class="tc-mqa-top">
                    <span class="tc-mqa-title">WhatsApp</span>
                </span>
                <span class="tc-mqa-sub">{{ $waConnected ? 'Terhubung' : 'Terputus' }}</span>
            </a>
            <a href="/admin/invoices" class="tc-mqa-btn">
                <span class="tc-mqa-top">
                    <span class="tc-mqa-title">Tagihan</span>
                </span>
                <span class="tc-mqa-sub">Cek &amp; isolir</span>
            </a>
            @if ($canSettings)
                <a href="/admin/settings" class="tc-mqa-btn">
                    <span class="tc-mqa-top">
                        <span class="tc-mqa-title">QRIS &amp; Rek</span>
                    </span>
                    <span class="tc-mqa-sub">Info bayar resmi</span>
                </a>
            @else
                <a href="/lapangan" class="tc-mqa-btn">
                    <span class="tc-mqa-top">
                        <span class="tc-mqa-title">Lapangan</span>
                    </span>
                    <span class="tc-mqa-sub">Mode kolektor</span>
                </a>
            @endif
        </div>

        @if ($canReports)
            <div class="tc-exec-kpi-grid">
                <a href="/admin/payments" class="tc-exec-kpi">
                    <div class="tc-exec-kpi-lbl">Pemasukan Bulan Ini</div>
                    <div class="tc-exec-kpi-val is-ok">{{ \App\Support\Money::formatRupiah($monthIncome) }}</div>
                    <div class="tc-exec-kpi-sub">
                        {{ $monthIncomeCount }} transaksi
                        @if ($incomeDeltaPercent !== null)
                            &middot; {{ $incomeDeltaPercent >= 0 ? '+' : '' }}{{ $incomeDeltaPercent }}% vs {{ $prevMonthLabel }}
                        @elseif ($prevMonthIncome > 0)
                            &middot; {{ $prevMonthLabel }}: {{ \App\Support\Money::formatRupiah($prevMonthIncome) }}
                        @endif
                    </div>
                </a>

                <a href="/admin/expenses" class="tc-exec-kpi">
                    <div class="tc-exec-kpi-lbl">Pengeluaran Bulan Ini</div>
                    <div class="tc-exec-kpi-val">{{ \App\Support\Money::formatRupiah($monthExpense) }}</div>
                    <div class="tc-exec-kpi-sub">Biaya operasional tercatat</div>
                </a>

                <a href="/admin/reports" class="tc-exec-kpi">
                    <div class="tc-exec-kpi-lbl">Laba Bersih Bulan Ini</div>
                    <div class="tc-exec-kpi-val {{ $netProfit >= 0 ? 'is-ok' : 'is-danger' }}">{{ \App\Support\Money::formatRupiah($netProfit) }}</div>
                    <div class="tc-exec-kpi-sub">Pemasukan dikurangi pengeluaran</div>
                </a>

                <a href="/admin/invoices" class="tc-exec-kpi">
                    <div class="tc-exec-kpi-top">
                        <span class="tc-exec-kpi-lbl">Rasio Penagihan</span>
                        <span class="tc-exec-rate-num">{{ $collectionRate }}%</span>
                    </div>
                    <div class="tc-exec-bar">
                        <div class="tc-exec-bar-fill" style="width: {{ $collectionRate }}%;"></div>
                    </div>
                    <div class="tc-exec-kpi-sub">Belum tertagih: {{ \App\Support\Money::formatRupiah($outstandingTotal) }}</div>
                </a>
            </div>
        @endif

        @php
            $hasAttention = $pendingTransfers > 0 || $newLeads > 0 || $pendingPackageChanges > 0 || $activeTickets > 0;
        @endphp
        @if ($hasAttention)
            <div class="tc-attn-row" aria-label="Perlu perhatian">
                <span class="tc-attn-label">Perlu Tindak Lanjut:</span>
                @if ($pendingTransfers > 0)
                    <a href="/admin/payment-confirmations" class="tc-attn-pill is-warn">{{ $pendingTransfers }} Konfirmasi Transfer</a>
                @endif
                @if ($newLeads > 0)
                    <a href="/admin/installation-leads" class="tc-attn-pill is-info">{{ $newLeads }} Pendaftar Baru</a>
                @endif
                @if ($pendingPackageChanges > 0)
                    <a href="/admin/package-change-requests" class="tc-attn-pill is-info">{{ $pendingPackageChanges }} Ganti Paket</a>
                @endif
                @if ($activeTickets > 0)
                    <a href="/admin/tickets" class="tc-attn-pill is-danger">{{ $activeTickets }} Tiket Aktif</a>
                @endif
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
