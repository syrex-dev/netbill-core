<x-filament-widgets::widget>
    <style>
        @media (max-width: 1023px) {
            .fi-header { display: none !important; }
            .fi-main { padding-top: 0.7rem !important; }
        }
    </style>

    <div
        class="tc-exec-wrap"
        x-data="{ activeGroup: null, groups: @js($mobileNavGroups) }"
        x-on:keydown.escape.window="activeGroup = null"
    >
        {{-- Mobile-only Executive Hero Card (compact, crisp, zero cut-off) --}}
        <div class="tc-exec-mob-hero">
            <div class="tc-mh-top">
                <span class="tc-mh-kicker">Ringkasan {{ $roleLabel }}</span>
                <span class="tc-mh-period">{{ $monthLabel }}</span>
            </div>
            @if ($canReports)
                <div class="tc-mh-stats">
                    <a href="/admin/payments" class="tc-mh-stat">
                        <span class="tc-mh-lbl">Pemasukan</span>
                        <span class="tc-mh-val">{{ \App\Support\Money::formatRupiah($monthIncome) }}</span>
                    </a>
                    <a href="/admin/reports" class="tc-mh-stat">
                        <span class="tc-mh-lbl">Laba Bersih</span>
                        <span class="tc-mh-val {{ $netProfit < 0 ? 'is-neg' : '' }}">{{ \App\Support\Money::formatRupiah($netProfit) }}</span>
                    </a>
                </div>
                <div class="tc-mh-progress">
                    <div class="tc-mh-progress-top">
                        <span>Rasio Penagihan</span>
                        <strong>{{ $collectionRate }}%</strong>
                    </div>
                    <div class="tc-mh-bar">
                        <div class="tc-mh-bar-fill" style="width: {{ $collectionRate }}%;"></div>
                    </div>
                    <div class="tc-mh-progress-sub">Belum tertagih {{ \App\Support\Money::formatRupiah($outstandingTotal) }}</div>
                </div>
            @endif
            <div class="tc-mh-sys">
                <span class="tc-mh-dot {{ $waConnected ? 'is-ok' : 'is-off' }}">WA {{ $waConnected ? 'Terhubung' : 'Terputus' }}</span>
                <span class="tc-mh-dot {{ $simulationMode ? 'is-sim' : ($routerOnline > 0 ? 'is-ok' : 'is-warn') }}">Router {{ $simulationMode ? 'Simulasi' : "{$routerOnline}/{$routerCount} Online" }}</span>
            </div>
        </div>

        <div class="tc-exec-head tc-exec-desktop-only">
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

        @php
            $hasAttention = $pendingTransfers > 0 || $newLeads > 0 || $pendingPackageChanges > 0 || $activeTickets > 0;
        @endphp
        @if ($hasAttention)
            <div class="tc-attn-row tc-attn-mob-top" aria-label="Perlu perhatian">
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

        {{-- Mobile-only: Airy Sidebar Icon-Tile Hub (tap any group tile -> slide-up submenu sheet!) --}}
        @if (! empty($mobileNavGroups))
            <div class="tc-mob-hub-section">
                <div class="tc-mob-hub-head">Menu Aplikasi</div>
                <div class="tc-mob-hub" role="navigation" aria-label="Menu utama aplikasi">
                    @foreach ($mobileNavGroups as $idx => $grp)
                        <button
                            type="button"
                            class="tc-hub-tile"
                            x-on:click="activeGroup = groups[{{ $idx }}]"
                        >
                            <span class="tc-hub-icon tone-{{ $grp['tone'] }}">
                                @switch($grp['key'])
                                    @case('pelanggan')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        @break
                                    @case('tagihan-pembayaran')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8"/></svg>
                                        @break
                                    @case('whatsapp')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        @break
                                    @case('operasional')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                        @break
                                    @case('hotspot-voucher')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/></svg>
                                        @break
                                    @case('keuangan-laporan')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                        @break
                                    @case('master-data')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                                        @break
                                    @default
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                                @endswitch
                                @if ($grp['badge'] > 0)
                                    <span class="tc-hub-badge">{{ $grp['badge'] > 99 ? '99+' : $grp['badge'] }}</span>
                                @endif
                            </span>
                            <span class="tc-hub-lbl">{{ $grp['short_label'] }}</span>
                        </button>
                    @endforeach

                    <a href="/lapangan" class="tc-hub-tile">
                        <span class="tc-hub-icon tone-teal">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                        </span>
                        <span class="tc-hub-lbl">Lapangan</span>
                    </a>
                </div>
            </div>

            {{-- Slide-up Submenu Bottom Sheet (appears when tapping any group tile) --}}
            <div
                class="tc-hub-sheet-backdrop"
                x-show="activeGroup"
                x-cloak
                x-on:click.self="activeGroup = null"
                role="dialog"
                aria-modal="true"
            >
                <div class="tc-hub-sheet" x-show="activeGroup">
                    <div class="tc-hub-sheet-handle" aria-hidden="true"></div>
                    <div class="tc-hub-sheet-head">
                        <h3 class="tc-hub-sheet-title" x-text="activeGroup ? activeGroup.label : ''"></h3>
                        <button type="button" class="tc-hub-sheet-close" x-on:click="activeGroup = null" aria-label="Tutup">&times;</button>
                    </div>
                    <div class="tc-hub-subgrid">
                        <template x-for="sub in (activeGroup ? activeGroup.items : [])" :key="sub.url + sub.label">
                            <a :href="sub.url" class="tc-hub-subtile">
                                <span class="tc-hub-subicon" :class="'tone-' + (sub.tone || (activeGroup ? activeGroup.tone : 'slate'))">
                                    <span class="tc-hub-subsvg" x-html="sub.icon_html"></span>
                                    <span class="tc-hub-badge" x-show="sub.badge" x-text="sub.badge"></span>
                                </span>
                                <span class="tc-hub-sublbl" x-text="sub.label"></span>
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        @if ($canReports)
            <a href="/admin/expenses" class="tc-mob-expense-row">
                <span class="tc-mob-expense-lbl">Pengeluaran Bulan Ini</span>
                <strong class="tc-mob-expense-val">{{ \App\Support\Money::formatRupiah($monthExpense) }}</strong>
            </a>

            <div class="tc-exec-kpi-grid tc-exec-desktop-only">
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
    </div>
</x-filament-widgets::widget>
