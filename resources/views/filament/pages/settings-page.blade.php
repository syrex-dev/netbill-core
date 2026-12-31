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

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Simpan Pengaturan
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
