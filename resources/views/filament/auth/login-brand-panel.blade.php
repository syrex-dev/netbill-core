@php
    try {
        $businessName = \App\Models\Setting::getValue('business.name', config('app.name', 'TantriCell'));
        $simulationMode = (bool) \App\Models\Setting::getValue('mikrotik.simulation_mode', true);
    } catch (\Throwable) {
        $businessName = config('app.name', 'TantriCell');
        $simulationMode = true;
    }
@endphp

<aside class="tc-auth-hero" aria-label="Tentang {{ $businessName }}">
    <div class="tc-auth-brand">
        <div class="tc-auth-logo" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12.55a11 11 0 0 1 14.08 0" />
                <path d="M1.42 9a16 16 0 0 1 21.16 0" />
                <path d="M8.53 16.11a6 6 0 0 1 6.95 0" />
                <circle cx="12" cy="20" r="1" fill="currentColor" />
            </svg>
        </div>
        <div>
            <div class="tc-auth-brand-name">{{ $businessName }}</div>
            <div class="tc-auth-brand-sub">ISP &amp; RT/RW Net Suite</div>
        </div>
    </div>

    <div class="tc-auth-copy">
        <h2 class="tc-auth-headline">
            Kelola pelanggan, tagihan, dan jaringan dalam satu kendali.
        </h2>
        <p class="tc-auth-desc">
            Dirancang khusus untuk operasional harian RT/RW Net: mulai dari pencatatan pembayaran door-to-door, pengingat WhatsApp, hingga pemantauan MikroTik secara aman.
        </p>

        <div class="tc-auth-features">
            <div class="tc-auth-feature">
                <span class="tc-auth-feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2" />
                        <path d="M2 10h20" />
                    </svg>
                </span>
                <div>
                    <div class="tc-auth-feature-title">Tagihan &amp; Kwitansi Otomatis</div>
                    <div class="tc-auth-feature-sub">Alokasi tagihan tertua, saldo pelanggan, &amp; cetak PDF instan</div>
                </div>
            </div>

            <div class="tc-auth-feature">
                <span class="tc-auth-feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </span>
                <div>
                    <div class="tc-auth-feature-title">Kontrol MikroTik Aman</div>
                    <div class="tc-auth-feature-sub">Mode baca saja, cocokkan secret manual, &amp; pemulihan profil asli</div>
                </div>
            </div>

            <div class="tc-auth-feature">
                <span class="tc-auth-feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                    </svg>
                </span>
                <div>
                    <div class="tc-auth-feature-title">WhatsApp &amp; Tim Lapangan</div>
                    <div class="tc-auth-feature-sub">Pengingat otomatis, tiket gangguan, &amp; mode HP teknisi/kolektor</div>
                </div>
            </div>
        </div>
    </div>

    <div class="tc-auth-hero-foot">
        <span class="tc-auth-status-dot">
            {{ $simulationMode ? 'Sistem Aktif · Simulasi Aman' : 'Sistem Aktif' }}
        </span>
        <span>&copy; {{ date('Y') }} {{ $businessName }}</span>
    </div>
</aside>
