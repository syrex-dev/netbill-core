<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Template & Langkah Wizard --}}
        <x-filament::section>
            <x-slot name="heading">
                Langkah Impor Pelanggan
            </x-slot>
            <x-slot name="description">
                Alur: 1. Unggah file (.xlsx / .csv) → 2. Pemetaan kolom → 3. Pratinjau &amp; konfirmasi → Proses lewat antrean.
            </x-slot>
            <x-slot name="headerEnd">
                <div class="flex flex-wrap gap-2">
                    <x-filament::button
                        tag="a"
                        href="{{ route('admin.downloads.customer-template', ['format' => 'xlsx']) }}"
                        color="gray"
                        size="sm"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Template .xlsx
                    </x-filament::button>
                    <x-filament::button
                        tag="a"
                        href="{{ route('admin.downloads.customer-template', ['format' => 'csv']) }}"
                        color="gray"
                        size="sm"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Template .csv
                    </x-filament::button>
                </div>
            </x-slot>

            {{-- Indikator Langkah --}}
            <div class="mb-6 grid grid-cols-3 gap-3 text-sm">
                <div class="rounded-lg border px-3 py-2 {{ $step === 1 ? 'border-sky-500 bg-sky-50 text-sky-900 dark:bg-sky-950/50 dark:text-sky-100' : 'border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400' }}">
                    <span class="font-semibold">1. Unggah File</span>
                </div>
                <div class="rounded-lg border px-3 py-2 {{ $step === 2 ? 'border-sky-500 bg-sky-50 text-sky-900 dark:bg-sky-950/50 dark:text-sky-100' : 'border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400' }}">
                    <span class="font-semibold">2. Pemetaan Kolom</span>
                </div>
                <div class="rounded-lg border px-3 py-2 {{ $step === 3 ? 'border-sky-500 bg-sky-50 text-sky-900 dark:bg-sky-950/50 dark:text-sky-100' : 'border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400' }}">
                    <span class="font-semibold">3. Pratinjau &amp; Konfirmasi</span>
                </div>
            </div>

            {{-- LANGKAH 1: UNGGAH --}}
            @if ($step === 1)
                <form wire:submit="proceedToMapping" class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">
                            Pilih file Excel (.xlsx) atau CSV (.csv) — maks. 5 MB
                        </label>
                        <input
                            type="file"
                            wire:model="uploadedFile"
                            accept=".xlsx,.csv,.txt"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 file:mr-4 file:rounded-md file:border-0 file:bg-sky-600 file:px-4 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:file:bg-sky-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                        />
                        @error('uploadedFile')
                            <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                        <div wire:loading wire:target="uploadedFile" class="mt-2 text-sm text-gray-500">
                            Mengunggah file...
                        </div>
                    </div>

                    <div class="rounded-lg bg-gray-50 p-3 text-xs text-gray-600 dark:bg-gray-800/60 dark:text-gray-300">
                        <p class="font-semibold">Aturan kolom:</p>
                        <p class="mt-1">• <strong>Wajib:</strong> nama, nomor_wa, alamat, paket, tanggal_jatuh_tempo</p>
                        <p>• <strong>Opsional:</strong> rt, rw, wilayah, tanggal_pasang, username_pppoe, catatan</p>
                        <p>• Paket harus sudah terdaftar di menu <em>Paket Internet</em>. Nomor WA sama pada nama berbeda tetap diimpor dan dicatat sebagai peringatan.</p>
                    </div>

                    <div class="flex justify-end">
                        <x-filament::button type="submit" icon="heroicon-o-arrow-right">
                            Lanjut ke Pemetaan Kolom
                        </x-filament::button>
                    </div>
                </form>
            @endif

            {{-- LANGKAH 2: PEMETAAN KOLOM --}}
            @if ($step === 2)
                <form wire:submit="proceedToPreview" class="space-y-4">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        File: <strong>{{ $originalFileName }}</strong>. Pastikan setiap kolom wajib dipetakan ke header yang sesuai di file Anda.
                    </p>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach ($this->schemaFields as $key => $meta)
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    {{ $meta['label'] }}
                                    @if ($meta['required'])
                                        <span class="text-danger-600">*</span>
                                    @else
                                        <span class="text-xs font-normal text-gray-500">(opsional)</span>
                                    @endif
                                </label>
                                <select
                                    wire:model="mapping.{{ $key }}"
                                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-sky-500 focus:ring-sky-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                                >
                                    <option value="">-- Tidak dipetakan --</option>
                                    @foreach ($headers as $header)
                                        <option value="{{ $header }}">{{ $header }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap justify-between gap-2 pt-2">
                        <x-filament::button type="button" color="gray" wire:click="resetWizard">
                            Ganti File
                        </x-filament::button>
                        <x-filament::button type="submit" icon="heroicon-o-eye">
                            Lihat Pratinjau
                        </x-filament::button>
                    </div>
                </form>
            @endif

            {{-- LANGKAH 3: PRATINJAU & KONFIRMASI --}}
            @if ($step === 3)
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-sky-50 p-3 text-sm text-sky-900 dark:bg-sky-950/50 dark:text-sky-100">
                        <span>File: <strong>{{ $originalFileName }}</strong> — terdeteksi <strong>{{ number_format($detectedRows, 0, ',', '.') }}</strong> baris data.</span>
                        <span class="text-xs">Menampilkan maksimal 10 baris pertama.</span>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    @foreach ($this->schemaFields as $key => $meta)
                                        @if (filled($mapping[$key] ?? null))
                                            <th class="whitespace-nowrap px-3 py-2 text-left font-semibold text-gray-700 dark:text-gray-200">
                                                {{ $meta['label'] }}
                                            </th>
                                        @endif
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
                                @forelse ($previewRows as $previewRow)
                                    <tr>
                                        @foreach ($this->schemaFields as $key => $meta)
                                            @if (filled($mapping[$key] ?? null))
                                                <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-300">
                                                    {{ $previewRow[$mapping[$key]] ?? '-' }}
                                                </td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="px-3 py-4 text-center text-gray-500">
                                            Tidak ada baris data untuk dipratinjau.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="max-w-md">
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                            Penanganan Duplikat (username PPPoE atau WA + nama)
                        </label>
                        <select
                            wire:model="duplicateMode"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-sky-500 focus:ring-sky-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                        >
                            @foreach (\App\Enums\ImportDuplicateMode::options() as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap justify-between gap-2 pt-2">
                        <div class="flex gap-2">
                            <x-filament::button type="button" color="gray" wire:click="$set('step', 2)">
                                Kembali ke Pemetaan
                            </x-filament::button>
                            <x-filament::button type="button" color="gray" wire:click="resetWizard">
                                Batal
                            </x-filament::button>
                        </div>
                        <x-filament::button type="button" wire:click="confirmImport" icon="heroicon-o-check">
                            Konfirmasi &amp; Proses ke Antrean
                        </x-filament::button>
                    </div>
                </div>
            @endif
        </x-filament::section>

        {{-- Riwayat Impor --}}
        <div @if($this->hasActiveBatch) wire:poll.4s @endif>
            <x-filament::section>
                <x-slot name="heading">
                    Riwayat Impor Terakhir
                </x-slot>
                <x-slot name="description">
                    Pastikan worker antrean berjalan (<code>php artisan queue:work</code>) agar batch berstatus <em>Menunggu</em> segera diproses.
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">#</th>
                                <th class="px-3 py-2 text-left font-semibold">File</th>
                                <th class="px-3 py-2 text-left font-semibold">Status</th>
                                <th class="px-3 py-2 text-right font-semibold">Total</th>
                                <th class="px-3 py-2 text-right font-semibold">Baru</th>
                                <th class="px-3 py-2 text-right font-semibold">Diperbarui</th>
                                <th class="px-3 py-2 text-right font-semibold">Dilewati</th>
                                <th class="px-3 py-2 text-right font-semibold">Gagal</th>
                                <th class="px-3 py-2 text-right font-semibold">Peringatan</th>
                                <th class="px-3 py-2 text-left font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($this->recentBatches as $batch)
                                <tr>
                                    <td class="px-3 py-2 text-gray-500">#{{ $batch->id }}</td>
                                    <td class="px-3 py-2">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ $batch->file_name }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $batch->created_at?->format('d M Y H:i') }} · {{ $batch->duplicate_mode?->label() }}
                                        </div>
                                        @if (!empty($batch->summary['fatal_error']))
                                            <div class="mt-1 text-xs text-danger-600 dark:text-danger-400">
                                                {{ $batch->summary['fatal_error'] }}
                                            </div>
                                        @endif
                                        @if (!empty($batch->summary['warnings']))
                                            <details class="mt-1 text-xs text-amber-700 dark:text-amber-400">
                                                <summary class="cursor-pointer">Lihat peringatan ({{ $batch->warnings }})</summary>
                                                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                                    @foreach ($batch->summary['warnings'] as $warning)
                                                        <li>{{ $warning }}</li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <x-filament::badge :color="$batch->status->color()">
                                            {{ $batch->status->label() }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-2 text-right">{{ number_format($batch->total, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-success-600 dark:text-success-400">{{ number_format($batch->success, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-sky-600 dark:text-sky-400">{{ number_format($batch->updated, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-gray-500">{{ number_format($batch->skipped, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-danger-600 dark:text-danger-400">{{ number_format($batch->failed, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-amber-600 dark:text-amber-400">{{ number_format($batch->warnings, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2">
                                        @if ($batch->error_report_path)
                                            <x-filament::button
                                                tag="a"
                                                href="{{ route('admin.downloads.import-errors', $batch) }}"
                                                size="xs"
                                                color="danger"
                                                icon="heroicon-o-arrow-down-tray"
                                            >
                                                Baris Gagal
                                            </x-filament::button>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-3 py-6 text-center text-gray-500">
                                        Belum ada riwayat impor pelanggan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
