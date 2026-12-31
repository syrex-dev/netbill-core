<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Filter Penerima &amp; Pesan Pengumuman
            </x-slot>
            <x-slot name="description">
                Pelanggan yang memilih berhenti menerima pengumuman otomatis dikecualikan.
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Wilayah</label>
                    <select
                        wire:model.live="areaId"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <option value="">Semua wilayah</option>
                        @foreach ($this->areas as $area)
                            <option value="{{ $area->id }}">{{ $area->display_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Status Pelanggan</label>
                    <select
                        wire:model.live="status"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <option value="">Semua status</option>
                        @foreach ($this->statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 rounded-lg bg-sky-50 p-3 text-sm text-sky-900 dark:bg-sky-950/50 dark:text-sky-100">
                Target penerima: <strong>{{ number_format($this->recipientCount, 0, ',', '.') }}</strong> pelanggan
                @if ($this->optedOutCount > 0)
                    · <span>{{ $this->optedOutCount }} pelanggan dikecualikan (opt-out pengumuman)</span>
                @endif
            </div>

            <div class="mt-4">
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                    Isi Pesan (variabel: <code>{nama}</code>)
                </label>
                <textarea
                    wire:model.live="messageBody"
                    rows="5"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                ></textarea>
            </div>

            <div class="mt-4 flex justify-end">
                <x-filament::button wire:click="openPreview" icon="heroicon-o-eye">
                    Pratinjau Sebelum Kirim
                </x-filament::button>
            </div>
        </x-filament::section>

        @if ($showPreview)
            <x-filament::section>
                <x-slot name="heading">
                    Pratinjau Pengiriman Massal
                </x-slot>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Contoh Pesan Ter-render</p>
                        <div class="whitespace-pre-line rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-100">{{ $this->sampleRendered }}</div>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Contoh Penerima (10 dari {{ $this->recipientCount }})
                        </p>
                        <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                            @forelse ($this->previewRecipients as $recipient)
                                <li class="flex justify-between px-3 py-2">
                                    <span>{{ $recipient->name }}</span>
                                    <span class="text-gray-500">{{ $recipient->phone }}</span>
                                </li>
                            @empty
                                <li class="px-3 py-3 text-gray-500">Tidak ada penerima yang cocok dengan filter.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <x-filament::button color="gray" wire:click="$set('showPreview', false)">
                        Batal
                    </x-filament::button>
                    <x-filament::button
                        color="primary"
                        wire:click="confirmSend"
                        icon="heroicon-o-paper-airplane"
                        :disabled="$this->recipientCount === 0"
                    >
                        Konfirmasi &amp; Antrekan {{ $this->recipientCount }} Pesan
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
