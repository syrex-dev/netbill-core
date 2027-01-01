<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Identitas Usaha &amp; Penagihan</x-slot>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">Nama Usaha</label>
                    <input type="text" wire:model="businessName" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Terbit Tagihan (H-X sebelum jatuh tempo)</label>
                    <input type="number" wire:model="issueDaysBeforeDue" min="1" max="28" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Batas Hari Tunggakan Isolir Otomatis</label>
                    <input type="number" wire:model="isolationGraceDays" min="1" max="60" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Sistem Penagihan</label>
                    <select wire:model="billingMode" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                        <option value="postpaid" @selected($billingMode === 'postpaid')>Pascabayar (pakai dulu, bayar bulan berikutnya)</option>
                        <option value="prepaid" @selected($billingMode === 'prepaid')>Prabayar (bayar di muka untuk bulan berjalan)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Biaya Pemasangan Baru (Rp)</label>
                    <input type="number" wire:model="billingInstallationFee" min="0" step="1000" placeholder="0" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    <p class="mt-1 text-xs text-gray-500">Ditagihkan sekali pada tagihan pertama (isi 0 jika gratis).</p>
                </div>
                <div class="flex items-center gap-3 pt-1 md:pt-6">
                    <input type="checkbox" wire:model="billingProrataEnabled" id="billing-prorata" class="h-4 w-4 rounded border-gray-300 text-sky-600" />
                    <label for="billing-prorata" class="text-sm font-medium">Hitung prorata otomatis untuk pemasangan tengah bulan</label>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Info Rekening Transfer Manual (Opsional, tanpa Payment Gateway)</label>
                    <textarea wire:model="billingBankAccounts" rows="2" placeholder="Contoh: BCA 1234567890 a.n. TantriCell" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Catatan Penagihan Door-to-Door</label>
                    <textarea wire:model="billingDoorToDoorNote" rows="2" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"></textarea>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Kanal Pembayaran Kolektor (Bank, E-Wallet &amp; QRIS Statis)</x-slot>
            <x-slot name="description">Daftar ini tampil langsung di aplikasi kolektor (/lapangan) untuk memudahkan pelanggan membayar lewat transfer atau scan QRIS (tanpa payment gateway). Menyimpan kanal terstruktur akan menyinkronkan info rekening ke Portal Pelanggan &amp; PDF Invoice.</x-slot>

            <div class="space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold">Daftar Rekening Bank &amp; E-Wallet</span>
                        <x-filament::button type="button" size="sm" color="gray" wire:click="addPaymentChannel" icon="heroicon-o-plus">
                            Tambah Rekening / E-Wallet
                        </x-filament::button>
                    </div>

                    @forelse ($paymentChannels as $idx => $channel)
                        <div class="grid grid-cols-1 gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700 md:grid-cols-12" wire:key="pay-ch-{{ $idx }}">
                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-medium">Jenis</label>
                                <select wire:model="paymentChannels.{{ $idx }}.type" class="block w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                                    <option value="bank">Bank</option>
                                    <option value="ewallet">E-Wallet</option>
                                </select>
                            </div>
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-medium">Nama Bank / E-Wallet</label>
                                <input type="text" wire:model="paymentChannels.{{ $idx }}.provider" placeholder="BCA / BRI / DANA / OVO" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                            </div>
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-medium">No. Rekening / No. HP</label>
                                <input type="text" wire:model="paymentChannels.{{ $idx }}.account_number" placeholder="1234567890" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                            </div>
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-medium">Atas Nama</label>
                                <input type="text" wire:model="paymentChannels.{{ $idx }}.account_name" placeholder="Nama pemilik" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                            </div>
                            <div class="flex items-end md:col-span-1">
                                <x-filament::button type="button" size="sm" color="danger" outlined wire:click="removePaymentChannel({{ $idx }})" class="w-full">
                                    Hapus
                                </x-filament::button>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-gray-300 p-3 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            Belum ada rekening/e-wallet terstruktur. Klik &ldquo;Tambah Rekening / E-Wallet&rdquo; agar kolektor dapat menyalin nomor dengan sekali ketuk.
                        </p>
                    @endforelse
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 dark:border-gray-700 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Gambar QRIS Statis (PNG/JPG/WEBP, maks 2 MB)</label>
                        <input type="file" wire:model="qrisImage" accept="image/png,image/jpeg,image/webp" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        @error('qrisImage')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        <div wire:loading wire:target="qrisImage" class="mt-1 text-xs text-gray-500">Mengunggah pratinjau QRIS...</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Nama Merchant QRIS (opsional)</label>
                        <input type="text" wire:model="qrisMerchantName" placeholder="Contoh: TantriCell Net" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">NMID QRIS (opsional)</label>
                        <input type="text" wire:model="qrisNmid" placeholder="Contoh: ID1020000000000" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                </div>

                @if ($existingQrisPath)
                    <div class="flex flex-wrap items-center gap-4 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                        <img src="{{ route('field.pwa.qris') }}?v={{ time() }}" alt="QRIS Statis" class="h-28 w-28 rounded-lg border border-gray-200 bg-white object-contain p-1 dark:border-gray-600" />
                        <div class="space-y-1 text-sm">
                            <div class="font-semibold">QRIS aktif tersimpan privat</div>
                            @if ($qrisMerchantName !== '')
                                <div class="text-gray-500 dark:text-gray-400">Merchant: {{ $qrisMerchantName }}</div>
                            @endif
                            <x-filament::button type="button" size="sm" color="danger" outlined wire:click="removeQris">
                                Hapus QRIS
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Aturan Pengiriman WhatsApp</x-slot>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
                <div>
                    <label class="mb-1 block text-sm font-medium">Jam Mulai (WIB)</label>
                    <input type="text" wire:model="waStartHour" placeholder="08:00" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Jam Selesai (WIB)</label>
                    <input type="text" wire:model="waEndHour" placeholder="20:00" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Jeda Min (detik)</label>
                    <input type="number" wire:model="waDelayMin" min="0" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Jeda Maks (detik)</label>
                    <input type="number" wire:model="waDelayMax" min="0" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Batas Harian</label>
                    <input type="number" wire:model="waDailyLimit" min="1" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">MikroTik</x-slot>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="flex items-center gap-3 pt-2">
                    <input type="checkbox" wire:model="mikrotikSimulation" id="sim-mode" class="h-4 w-4 rounded border-gray-300 text-sky-600" />
                    <label for="sim-mode" class="text-sm font-medium">Aktifkan Mode Simulasi (tidak mengubah router asli)</label>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Nama Profil PPPoE Isolir Default</label>
                    <input type="text" wire:model="mikrotikIsolationProfile" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Monitoring &amp; Peringatan Router</x-slot>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
                <div>
                    <label class="mb-1 block text-sm font-medium">WhatsApp Pemilik (Alert)</label>
                    <input type="text" wire:model="monitoringOwnerWhatsapp" placeholder="6281234567890" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Telegram Chat ID</label>
                    <input type="text" wire:model="monitoringTelegramChatId" placeholder="-1001234567890" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Cooldown Alert (menit)</label>
                    <input type="number" wire:model="monitoringCooldownMinutes" min="1" max="1440" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Ambang Putus Massal</label>
                    <input type="number" wire:model="monitoringMassDisconnectThreshold" min="1" max="500" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Retensi Backup Router (hari)</label>
                    <input type="number" wire:model="monitoringBackupRetentionDays" min="1" max="365" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Deteksi Dini Gangguan &amp; Peringatan Telegram (Bagian 12.7)</x-slot>
            <x-slot name="description">Peringatan insiden terkonfirmasi dikirim ke satu grup Telegram (Pemilik &amp; teknisi). Tiket gangguan otomatis dibuat terbuka untuk semua teknisi (belum ditugaskan).</x-slot>

            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Konfirmasi Gagal (× cek)</label>
                        <input type="number" wire:model="confirmFailChecks" min="1" max="10" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Konfirmasi Pulih (× cek)</label>
                        <input type="number" wire:model="confirmRecoverChecks" min="1" max="10" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Konfirmasi Putus ODP (× cek)</label>
                        <input type="number" wire:model="odpConfirmChecks" min="1" max="10" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium">
                            <input type="checkbox" wire:model="autoTicketEnabled" class="h-4 w-4 rounded border-gray-300 text-sky-600" />
                            Buat Tiket Otomatis
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 dark:border-gray-700 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Ambang Putus per ODP</label>
                        <input type="number" wire:model="odpDisconnectThreshold" min="2" max="100" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Ambang Putus per Area</label>
                        <input type="number" wire:model="areaDisconnectThreshold" min="2" max="200" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Ambang Flapping (× putus)</label>
                        <input type="number" wire:model="flappingThreshold" min="2" max="50" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Jendela Flapping (menit)</label>
                        <input type="number" wire:model="flappingWindowMinutes" min="10" max="1440" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 dark:border-gray-700 md:grid-cols-3">
                    <div class="flex items-center gap-2 pt-2">
                        <input type="checkbox" wire:model="wanCheckEnabled" id="wan-check-enabled" class="h-4 w-4 rounded border-gray-300 text-sky-600" />
                        <label for="wan-check-enabled" class="text-sm font-medium">Aktifkan Cek Internet Utama (WAN Ping via policy=test)</label>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium">Target IP WAN Ping (pisahkan koma)</label>
                        <input type="text" wire:model="wanPingTargets" placeholder="1.1.1.1,8.8.8.8" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 dark:border-gray-700 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Batas CPU Tinggi (%)</label>
                        <input type="number" wire:model="cpuHighPercent" min="30" max="100" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Batas Suhu Tinggi (°C)</label>
                        <input type="number" wire:model="tempHighCelsius" min="40" max="110" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Koreksi Voltase Min (V, opsional)</label>
                        <input type="number" step="0.1" wire:model="voltageMin" placeholder="Otomatis (-15%)" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Koreksi Voltase Maks (V, opsional)</label>
                        <input type="number" step="0.1" wire:model="voltageMax" placeholder="Otomatis (+15%)" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        @error('voltageMax') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="rounded-lg border border-sky-200 bg-sky-50/70 p-3 text-xs text-sky-900 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200">
                    <div class="font-semibold">Acuan Voltase RB5009 Otomatis (tanpa asumsi 24V)</div>
                    <p class="mt-1">RB5009 mendukung input 12–57V (jack DC, PoE-in, atau terminal 2-pin). Sistem mempelajari nilai normal dari <code>/system/health</code> dan memakai batas ±15% bila kolom koreksi manual dikosongkan.</p>
                    @if (! empty($voltageBaselines))
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($voltageBaselines as $sensor => $volt)
                                <li class="rounded bg-white px-2 py-1 font-mono text-[11px] shadow-sm dark:bg-gray-900">
                                    {{ $sensor }}: <strong>{{ number_format((float) $volt, 1) }} V</strong>
                                    (rentang {{ number_format((float) $volt * 0.85, 1) }}–{{ number_format((float) $volt * 1.15, 1) }} V)
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-1 italic opacity-80">Belum ada pembacaan voltase tersimpan - akan terisi otomatis saat pengecekan router berjalan.</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 dark:border-gray-700 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Batas Watchdog Macet (menit)</label>
                        <input type="number" wire:model="watchdogStaleMinutes" min="3" max="120" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium">URL Dead-Man's-Switch Eksternal (HTTPS, mis. Healthchecks.io)</label>
                        <input type="url" wire:model="heartbeatWebhookUrl" placeholder="https://hc-ping.com/xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        @error('heartbeatWebhookUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">OLT HSGQ EPON (SNMP Baca Saja via WireGuard)</x-slot>
            <x-slot name="description">SNMP bersifat hanya baca, wajib memakai community non-default (bukan &ldquo;public&rdquo;/&ldquo;private&rdquo;), dan hanya boleh menjangkau IP privat lewat VPN WireGuard. Pemantauan OLT tetap nonaktif sampai model &amp; firmware terdeteksi dan diverifikasi. Semua OID HSGQ berstatus BELUM DIVERIFIKASI.</x-slot>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium">IP Privat OLT (via VPN)</label>
                        <input type="text" wire:model="oltHost" placeholder="192.168.100.2" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        @error('oltHost') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Port SNMP</label>
                        <input type="number" wire:model="oltSnmpPort" min="1" max="65535" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Community Read-Only {{ $oltCommunitySaved ? '(tersimpan terenkripsi)' : '' }}</label>
                        <input type="password" wire:model="oltSnmpCommunity" placeholder="{{ $oltCommunitySaved ? 'Kosongkan jika tidak diubah' : 'Bukan public/private' }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        @error('oltSnmpCommunity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-end">
                        <x-filament::button type="button" color="gray" wire:click="detectOlt" icon="heroicon-o-magnifying-glass" class="w-full">
                            Deteksi Model &amp; Firmware
                        </x-filament::button>
                    </div>
                </div>

                @if ($oltDetectMessage !== '')
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">{{ $oltDetectMessage }}</p>
                @endif

                <div class="grid grid-cols-1 gap-4 rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700 md:grid-cols-3">
                    <div>
                        <span class="text-xs text-gray-500">Model Terdeteksi</span>
                        <div class="font-semibold">{{ $oltDetectedModel !== '' ? $oltDetectedModel : 'Belum terdeteksi' }}</div>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500">Firmware Terdeteksi</span>
                        <div class="font-semibold">{{ $oltDetectedFirmware !== '' ? $oltDetectedFirmware : 'Belum terdeteksi' }}</div>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500">Status OID HSGQ</span>
                        <div class="font-semibold text-amber-600 dark:text-amber-400">BELUM DIVERIFIKASI</div>
                    </div>
                    @if ($oltDetectedSysDescr !== '')
                        <div class="md:col-span-3">
                            <span class="text-xs text-gray-500">sysDescr</span>
                            <div class="font-mono text-xs break-all">{{ $oltDetectedSysDescr }}</div>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Ambang Rx Peringatan (dBm)</label>
                        <input type="number" step="0.1" wire:model="oltRxWarnDbm" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Ambang Rx Kritis (dBm)</label>
                        <input type="number" step="0.1" wire:model="oltRxCriticalDbm" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium">
                            <input type="checkbox" wire:model="oltVerified" @disabled($oltDetectedModel === '') class="h-4 w-4 rounded border-gray-300 text-sky-600 disabled:opacity-50" />
                            Model &amp; Firmware Cocok
                        </label>
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium">
                            <input type="checkbox" wire:model="oltEnabled" @disabled($oltDetectedModel === '' || ! $oltVerified) class="h-4 w-4 rounded border-gray-300 text-sky-600 disabled:opacity-50" />
                            Aktifkan Polling OLT
                        </label>
                        @error('oltEnabled') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </x-filament::section>

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Simpan Pengaturan
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
