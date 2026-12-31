<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Status & Kontrol Sesi --}}
        <x-filament::section>
            <x-slot name="heading">
                Status Koneksi WhatsApp
            </x-slot>
            <x-slot name="description">
                Driver aktif: <strong>{{ strtoupper(config('services.waha.driver', 'waha')) }}</strong> · Session: <code>{{ config('services.waha.session', 'default') }}</code>
            </x-slot>

            <div class="space-y-4">
                <div class="flex items-center justify-between rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-gray-500">Status Sesi</div>
                        <div class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">
                            {{ $connection['status'] }}
                        </div>
                        @if ($connection['connected'] && $connection['phone'])
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                {{ $connection['name'] ?? 'WhatsApp' }} · {{ $connection['phone'] }}
                            </div>
                        @endif
                    </div>
                    <x-filament::badge :color="$connection['connected'] ? 'success' : 'warning'">
                        {{ $connection['connected'] ? 'Terhubung' : 'Belum Terhubung' }}
                    </x-filament::badge>
                </div>

                @if ($connection['error'])
                    <div class="rounded-lg border border-danger-200 bg-danger-50 p-3 text-sm text-danger-700">
                        <div class="font-semibold">Layanan WhatsApp (WAHA) belum terjangkau</div>
                        <div class="mt-1 text-xs">Pastikan container WAHA aktif di WSL Ubuntu, atau aktifkan mode simulasi (<code>WAHA_DRIVER=fake</code>) di <code>.env</code> untuk pengujian offline.</div>
                        <details class="mt-2 text-xs">
                            <summary class="cursor-pointer font-medium">Lihat detail teknis</summary>
                            <div class="mt-1 font-mono">{{ $connection['error'] }}</div>
                        </details>
                    </div>
                @endif

                <div class="flex flex-wrap gap-2">
                    <x-filament::button wire:click="refreshStatus" color="gray" icon="heroicon-o-arrow-path">
                        Perbarui Status
                    </x-filament::button>
                    <x-filament::button wire:click="connect" color="primary" icon="heroicon-o-link">
                        Sambungkan / Mulai Ulang
                    </x-filament::button>
                    <x-filament::button wire:click="disconnect" color="danger" icon="heroicon-o-power">
                        Putuskan Sesi
                    </x-filament::button>
                </div>

                @if ($qrDataUri)
                    <div class="rounded-lg border border-dashed border-gray-300 bg-white p-4 text-center dark:border-gray-600">
                        <p class="mb-3 text-sm font-medium text-gray-700">
                            Scan QR ini menggunakan aplikasi WhatsApp → Perangkat Tertaut
                        </p>
                        <img src="{{ $qrDataUri }}" alt="QR Code WhatsApp" class="mx-auto h-52 w-52 rounded border" />
                    </div>
                @elseif (! $connection['connected'])
                    <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-800/60 dark:text-gray-300">
                        QR code belum tersedia. Pastikan container WAHA berjalan di WSL Ubuntu (<code>docker compose -f docker-compose.waha.yml up -d</code>) lalu klik <strong>Sambungkan / Mulai Ulang</strong>.
                    </div>
                @endif
            </div>
        </x-filament::section>

        {{-- Pesan Uji --}}
        <x-filament::section>
            <x-slot name="heading">
                Kirim Pesan Uji
            </x-slot>
            <x-slot name="description">
                Pastikan koneksi bekerja sebelum mengaktifkan pengiriman otomatis atau massal.
            </x-slot>

            <form wire:submit="sendTestMessage" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Nomor WhatsApp Tujuan
                    </label>
                    <input
                        type="text"
                        wire:model="testPhone"
                        placeholder="081234567890"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Isi Pesan Uji
                    </label>
                    <textarea
                        wire:model="testBody"
                        rows="4"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    ></textarea>
                </div>
                <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                    Kirim Pesan Uji
                </x-filament::button>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
