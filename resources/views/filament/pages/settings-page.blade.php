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
