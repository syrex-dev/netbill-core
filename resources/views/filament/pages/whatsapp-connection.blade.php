<x-filament-panels::page>
    @php
        $meta = $this->statusMeta;
        $driver = strtolower((string) config('services.waha.driver', 'waha'));
        $isFake = $driver === 'fake';
        $engine = strtoupper((string) config('services.waha.engine', 'NOWEB'));
        $session = (string) config('services.waha.session', 'default');
        $webhookConfigured = trim((string) config('services.waha.webhook_url', '')) !== ''
            && trim((string) config('services.waha.webhook_secret', '')) !== '';
        $shouldPoll = ! $connection['connected'] && in_array(strtoupper((string) $connection['status']), ['SCAN_QR_CODE', 'STARTING'], true);
        $accountName = $connection['name'] ?: 'WhatsApp Bisnis';
        $initials = collect(explode(' ', trim($accountName)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'WA';
    @endphp

    <div class="tc-wa-page" @if ($shouldPoll) wire:poll.8s="refreshStatus" @endif>
        <div class="tc-wa-grid">
            {{-- Kolom Kiri: Status, Aksi & Scan QR Perangkat Tertaut --}}
            <div class="tc-wa-col">
                <section class="tc-wa-card">
                    <div class="tc-wa-card-head">
                        <div>
                            <h2 class="tc-wa-title">Status Koneksi</h2>
                            <p class="tc-wa-subtitle">{{ $meta['summary'] }}</p>
                        </div>
                        <span class="tc-wa-pill tc-wa-pill--{{ $meta['tone'] }}">
                            <span class="tc-wa-dot tc-wa-dot--{{ $meta['tone'] }}"></span>
                            {{ $meta['label'] }}
                        </span>
                    </div>

                    <div class="tc-wa-account">
                        <div class="tc-wa-avatar {{ $connection['connected'] ? 'is-online' : '' }}">
                            {{ $connection['connected'] ? $initials : 'WA' }}
                        </div>
                        <div class="tc-wa-account-info">
                            <div class="tc-wa-account-name">
                                {{ $connection['connected'] ? $accountName : 'Belum ada perangkat tertaut' }}
                            </div>
                            <div class="tc-wa-account-sub">
                                @if ($connection['connected'] && $this->formattedPhone)
                                    <span class="tc-wa-mono">{{ $this->formattedPhone }}</span>
                                    <span class="tc-wa-sep">·</span>
                                @endif
                                <span>Kode sesi: <span class="tc-wa-mono">{{ $connection['status'] }}</span></span>
                            </div>
                        </div>
                        <span class="tc-wa-engine-chip">
                            {{ $this->engineLabel }}
                        </span>
                    </div>

                    @if ($connection['error'])
                        <div class="tc-wa-alert tc-wa-alert--danger">
                            <div class="tc-wa-alert-title">Layanan WhatsApp (WAHA) belum terjangkau</div>
                            <p class="tc-wa-alert-text">
                                Pastikan container WAHA berjalan (<code>docker compose -f docker-compose.waha.yml up -d</code>) atau aktifkan mode simulasi (<code>WAHA_DRIVER=fake</code>) di <code>.env</code> untuk pengujian offline.
                            </p>
                            <details class="tc-wa-details">
                                <summary>Lihat detail teknis</summary>
                                <pre>{{ $connection['error'] }}</pre>
                            </details>
                        </div>
                    @endif

                    <div class="tc-wa-actions">
                        @if ($connection['connected'])
                            <button type="button" wire:click="connect" wire:loading.attr="disabled" class="tc-wa-btn tc-wa-btn--primary">
                                <x-filament::icon icon="heroicon-o-arrow-path" class="tc-wa-icon" />
                                <span>Mulai Ulang Sesi</span>
                            </button>
                            <button type="button" wire:click="refreshStatus" wire:loading.attr="disabled" class="tc-wa-btn tc-wa-btn--secondary">
                                <x-filament::icon icon="heroicon-o-signal" class="tc-wa-icon" />
                                <span>Cek Status</span>
                            </button>
                            <button
                                type="button"
                                wire:click="disconnect"
                                wire:loading.attr="disabled"
                                wire:confirm="Putuskan sesi WhatsApp ini? Setelah diputuskan, Anda perlu memindai QR Code kembali melalui menu Perangkat Tertaut."
                                class="tc-wa-btn tc-wa-btn--danger"
                            >
                                <x-filament::icon icon="heroicon-o-power" class="tc-wa-icon" />
                                <span>{{ $isFake ? 'Putuskan (Tes QR)' : 'Putuskan Sesi' }}</span>
                            </button>
                        @else
                            <button type="button" wire:click="connect" wire:loading.attr="disabled" class="tc-wa-btn tc-wa-btn--primary">
                                <x-filament::icon icon="heroicon-o-qr-code" class="tc-wa-icon" />
                                <span>{{ $isFake ? 'Sambungkan Simulasi' : 'Mulai Sesi & Buat QR' }}</span>
                            </button>
                            <button type="button" wire:click="refreshStatus" wire:loading.attr="disabled" class="tc-wa-btn tc-wa-btn--secondary">
                                <x-filament::icon icon="heroicon-o-arrow-path" class="tc-wa-icon" />
                                <span>Perbarui QR</span>
                            </button>
                        @endif
                    </div>

                    <div class="tc-wa-foot-note">
                        <span>Terakhir dicek: <strong class="tc-wa-mono">{{ $lastCheckedAt ?: now()->format('H:i:s') }}</strong> WIB</span>
                        @if ($shouldPoll)
                            <span class="tc-wa-live">Memantau otomatis tiap 8 detik</span>
                        @endif
                    </div>
                </section>

                {{-- Area Scan QR / Panduan Perangkat Tertaut --}}
                <section class="tc-wa-card">
                    <div class="tc-wa-card-head">
                        <div>
                            <h2 class="tc-wa-title">Scan Perangkat Tertaut (QR Code)</h2>
                            <p class="tc-wa-subtitle">
                                Menggunakan gateway WAHA dengan engine <strong>{{ $isFake ? 'NOWEB (Baileys) — Mode Simulasi' : ($engine === 'NOWEB' ? 'NOWEB (Baileys)' : $engine) }}</strong>
                            </p>
                        </div>
                    </div>

                    @if ($qrDataUri)
                        <div class="tc-wa-qr-wrap">
                            <div class="tc-wa-qr-frame">
                                <img src="{{ $qrDataUri }}" alt="QR Code WhatsApp" class="tc-wa-qr-img" />
                            </div>
                            <div class="tc-wa-steps">
                                <div class="tc-wa-steps-title">Cara menautkan WhatsApp:</div>
                                <ol>
                                    <li>Buka aplikasi <strong>WhatsApp</strong> di ponsel Anda.</li>
                                    <li>Pilih menu <strong>⋮ / Pengaturan</strong> → <strong>Perangkat Tertaut</strong>.</li>
                                    <li>Ketuk <strong>Tautkan Perangkat</strong> lalu arahkan kamera ke QR ini.</li>
                                    <li>Tunggu beberapa detik hingga status berubah menjadi <strong>Terhubung</strong>.</li>
                                </ol>
                                @if ($isFake)
                                    <p class="tc-wa-hint">
                                        Anda sedang berada di <strong>Mode Simulasi</strong>. QR di atas hanya contoh tampilan. Klik <strong>Sambungkan Simulasi</strong> untuk kembali ke status terhubung.
                                    </p>
                                @endif
                            </div>
                        </div>
                    @elseif ($connection['connected'])
                        <div class="tc-wa-connected-box">
                            <div class="tc-wa-connected-icon">
                                <x-filament::icon icon="heroicon-o-check-circle" class="tc-wa-icon-lg" />
                            </div>
                            <div>
                                <div class="tc-wa-connected-title">Perangkat sudah tertaut</div>
                                <p class="tc-wa-connected-text">
                                    QR Code tidak diperlukan selama sesi aktif. Jika ingin mengganti nomor atau mencoba alur scan ulang, klik <strong>{{ $isFake ? 'Putuskan (Tes QR)' : 'Putuskan Sesi' }}</strong> di atas.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="tc-wa-empty-qr">
                            <x-filament::icon icon="heroicon-o-qr-code" class="tc-wa-empty-icon" />
                            <div class="tc-wa-empty-title">QR Code belum tersedia</div>
                            <p class="tc-wa-empty-text">
                                Klik <strong>Mulai Sesi &amp; Buat QR</strong> lalu tunggu beberapa detik. Pastikan container WAHA berjalan dengan engine <code>NOWEB</code> (Baileys) agar hemat memori di VPS.
                            </p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Kolom Kanan: Kirim Pesan Uji --}}
            <div class="tc-wa-col">
                <section class="tc-wa-card">
                    <div class="tc-wa-card-head">
                        <div>
                            <h2 class="tc-wa-title">Kirim Pesan Uji</h2>
                            <p class="tc-wa-subtitle">Pastikan format pesan dan koneksi bekerja sebelum mengaktifkan pengingat otomatis.</p>
                        </div>
                    </div>

                    <div class="tc-wa-presets" role="tablist" aria-label="Contoh isi pesan">
                        <button type="button" wire:click="applyPreset('koneksi')" class="tc-wa-chip {{ $activePreset === 'koneksi' ? 'is-active' : '' }}">
                            Tes Koneksi
                        </button>
                        <button type="button" wire:click="applyPreset('tagihan')" class="tc-wa-chip {{ $activePreset === 'tagihan' ? 'is-active' : '' }}">
                            Pengingat Tagihan
                        </button>
                        <button type="button" wire:click="applyPreset('gangguan')" class="tc-wa-chip {{ $activePreset === 'gangguan' ? 'is-active' : '' }}">
                            Info Gangguan
                        </button>
                    </div>

                    <form wire:submit="sendTestMessage" class="tc-wa-form">
                        <div class="tc-wa-field">
                            <label for="wa-test-phone" class="tc-wa-label">Nomor WhatsApp Tujuan</label>
                            <input
                                id="wa-test-phone"
                                type="tel"
                                wire:model="testPhone"
                                placeholder="081234567890 atau 6281234567890"
                                class="tc-wa-input tc-wa-mono"
                                autocomplete="tel"
                            />
                            <span class="tc-wa-help">Otomatis dinormalisasi ke format internasional <code>628...</code></span>
                        </div>

                        <div class="tc-wa-field">
                            <div class="tc-wa-label-row">
                                <label for="wa-test-body" class="tc-wa-label">Isi Pesan Uji</label>
                                <span class="tc-wa-counter">{{ mb_strlen($testBody) }} karakter</span>
                            </div>
                            <textarea
                                id="wa-test-body"
                                wire:model.live="testBody"
                                rows="5"
                                class="tc-wa-input tc-wa-textarea"
                                placeholder="Tulis pesan pengujian di sini..."
                            ></textarea>
                        </div>

                        {{-- Pratinjau tampilan di layar pelanggan --}}
                        <div class="tc-wa-preview">
                            <div class="tc-wa-preview-label">Pratinjau Pesan</div>
                            <div class="tc-wa-bubble">
                                <div class="tc-wa-bubble-text">{{ trim($testBody) !== '' ? $testBody : 'Isi pesan akan tampil di sini...' }}</div>
                                <div class="tc-wa-bubble-meta">{{ now()->format('H:i') }} ✓✓</div>
                            </div>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="sendTestMessage" class="tc-wa-btn tc-wa-btn--primary tc-wa-btn--block">
                            <x-filament::icon icon="heroicon-o-paper-airplane" class="tc-wa-icon" />
                            <span wire:loading.remove wire:target="sendTestMessage">Kirim Pesan Uji</span>
                            <span wire:loading wire:target="sendTestMessage">Mengirim...</span>
                        </button>
                    </form>
                </section>
            </div>
        </div>

        {{-- Ringkasan Teknis Ringkas --}}
        <section class="tc-wa-meta-grid" aria-label="Informasi Teknis WhatsApp">
            <div class="tc-wa-meta-item">
                <span class="tc-wa-meta-label">Driver Aktif</span>
                <span class="tc-wa-meta-val">{{ strtoupper($driver) }}</span>
            </div>
            <div class="tc-wa-meta-item">
                <span class="tc-wa-meta-label">Engine Gateway</span>
                <span class="tc-wa-meta-val">{{ $engine === 'NOWEB' ? 'NOWEB (Baileys)' : $engine }}</span>
            </div>
            <div class="tc-wa-meta-item">
                <span class="tc-wa-meta-label">Nama Sesi</span>
                <span class="tc-wa-meta-val tc-wa-mono">{{ $session }}</span>
            </div>
            <div class="tc-wa-meta-item">
                <span class="tc-wa-meta-label">Webhook Status Pesan</span>
                <span class="tc-wa-meta-val {{ $webhookConfigured ? 'is-ok' : 'is-warn' }}">
                    {{ $webhookConfigured ? 'Terkonfigurasi' : 'Belum Diatur' }}
                </span>
            </div>
        </section>
    </div>
</x-filament-panels::page>
