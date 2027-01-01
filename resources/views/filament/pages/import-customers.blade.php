<x-filament-panels::page>
    <div class="tc-imp-page">
        {{-- Bagian Wizard Impor Pelanggan --}}
        <section class="tc-imp-card">
            <div class="tc-imp-head">
                <div>
                    <h2 class="tc-imp-title">Impor Data Pelanggan</h2>
                    <p class="tc-imp-subtitle">
                        Unggah file Excel atau CSV, petakan kolom, periksa pratinjau, lalu proses lewat antrean.
                    </p>
                </div>
                <div class="tc-imp-templates">
                    <a href="{{ route('admin.downloads.customer-template', ['format' => 'xlsx']) }}" class="tc-imp-tpl-btn">
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="tc-imp-icon" />
                        <span>Template .xlsx</span>
                    </a>
                    <a href="{{ route('admin.downloads.customer-template', ['format' => 'csv']) }}" class="tc-imp-tpl-btn">
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="tc-imp-icon" />
                        <span>Template .csv</span>
                    </a>
                </div>
            </div>

            {{-- Stepper 3 Langkah (ringkas di mobile, lega di desktop) --}}
            <ol class="tc-imp-stepper" aria-label="Tahapan impor">
                <li class="tc-imp-step {{ $step === 1 ? 'is-active' : ($step > 1 ? 'is-done' : '') }}">
                    <span class="tc-imp-step-num">{{ $step > 1 ? '✓' : '1' }}</span>
                    <span class="tc-imp-step-label">Unggah</span>
                </li>
                <li class="tc-imp-step {{ $step === 2 ? 'is-active' : ($step > 2 ? 'is-done' : '') }}">
                    <span class="tc-imp-step-num">{{ $step > 2 ? '✓' : '2' }}</span>
                    <span class="tc-imp-step-label">Petakan</span>
                </li>
                <li class="tc-imp-step {{ $step === 3 ? 'is-active' : '' }}">
                    <span class="tc-imp-step-num">3</span>
                    <span class="tc-imp-step-label">Pratinjau</span>
                </li>
            </ol>

            {{-- LANGKAH 1: UNGGAH FILE --}}
            @if ($step === 1)
                <form wire:submit="proceedToMapping" class="tc-imp-form">
                    <label for="tc-import-file" class="tc-imp-dropzone {{ $uploadedFile ? 'has-file' : '' }}">
                        <input
                            id="tc-import-file"
                            type="file"
                            wire:model="uploadedFile"
                            accept=".xlsx,.csv,.txt"
                            class="tc-imp-file-input"
                        />
                        <span class="tc-imp-drop-icon">
                            <x-filament::icon icon="heroicon-o-document-arrow-up" class="tc-imp-icon-lg" />
                        </span>
                        @if ($uploadedFile)
                            <span class="tc-imp-drop-title">{{ $uploadedFile->getClientOriginalName() }}</span>
                            <span class="tc-imp-drop-sub">
                                {{ number_format($uploadedFile->getSize() / 1024, 1, ',', '.') }} KB · Ketuk untuk ganti file
                            </span>
                        @else
                            <span class="tc-imp-drop-title">Pilih file Excel (.xlsx) atau CSV (.csv)</span>
                            <span class="tc-imp-drop-sub">Maksimal ukuran file 5 MB</span>
                        @endif
                        <span wire:loading wire:target="uploadedFile" class="tc-imp-uploading">
                            Mengunggah file...
                        </span>
                    </label>

                    @error('uploadedFile')
                        <p class="tc-imp-error">{{ $message }}</p>
                    @enderror

                    <div class="tc-imp-rules">
                        <div class="tc-imp-rule-group">
                            <span class="tc-imp-rule-label">Kolom Wajib (5)</span>
                            <div class="tc-imp-chips">
                                @foreach (['nama', 'nomor_wa', 'alamat', 'paket', 'tanggal_jatuh_tempo'] as $col)
                                    <span class="tc-imp-chip tc-imp-chip--req">{{ $col }}</span>
                                @endforeach
                            </div>
                        </div>
                        <div class="tc-imp-rule-group">
                            <span class="tc-imp-rule-label">Kolom Opsional (6)</span>
                            <div class="tc-imp-chips">
                                @foreach (['rt', 'rw', 'wilayah', 'tanggal_pasang', 'username_pppoe', 'catatan'] as $col)
                                    <span class="tc-imp-chip">{{ $col }}</span>
                                @endforeach
                            </div>
                        </div>
                        <p class="tc-imp-rule-note">
                            Nama paket harus sudah terdaftar di menu <em>Paket Internet</em>. Nomor WA sama pada nama berbeda tetap diimpor dan dicatat sebagai peringatan.
                        </p>
                    </div>

                    <div class="tc-imp-actions tc-imp-actions--end">
                        <button type="submit" wire:loading.attr="disabled" wire:target="uploadedFile,proceedToMapping" class="tc-imp-btn tc-imp-btn--primary">
                            <x-filament::icon icon="heroicon-o-arrow-right" class="tc-imp-icon" />
                            <span wire:loading.remove wire:target="proceedToMapping">Lanjut ke Pemetaan Kolom</span>
                            <span wire:loading wire:target="proceedToMapping">Membaca file...</span>
                        </button>
                    </div>
                </form>
            @endif

            {{-- LANGKAH 2: PEMETAAN KOLOM --}}
            @if ($step === 2)
                <form wire:submit="proceedToPreview" class="tc-imp-form">
                    <div class="tc-imp-banner">
                        <span>File: <strong>{{ $originalFileName }}</strong></span>
                        <span class="tc-imp-banner-sub">Pastikan semua kolom bertanda wajib sudah dipetakan.</span>
                    </div>

                    <div class="tc-imp-map-grid">
                        @foreach ($this->schemaFields as $key => $meta)
                            <div class="tc-imp-field">
                                <label for="map-{{ $key }}" class="tc-imp-label">
                                    <span>{{ $meta['label'] }}</span>
                                    @if ($meta['required'])
                                        <span class="tc-imp-tag tc-imp-tag--req">Wajib</span>
                                    @else
                                        <span class="tc-imp-tag">Opsional</span>
                                    @endif
                                </label>
                                <select id="map-{{ $key }}" wire:model="mapping.{{ $key }}" class="tc-imp-select">
                                    <option value="">-- Tidak dipetakan --</option>
                                    @foreach ($headers as $header)
                                        <option value="{{ $header }}">{{ $header }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div class="tc-imp-actions">
                        <button type="button" wire:click="resetWizard" class="tc-imp-btn tc-imp-btn--secondary">
                            Ganti File
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="proceedToPreview" class="tc-imp-btn tc-imp-btn--primary">
                            <x-filament::icon icon="heroicon-o-eye" class="tc-imp-icon" />
                            <span>Lihat Pratinjau</span>
                        </button>
                    </div>
                </form>
            @endif

            {{-- LANGKAH 3: PRATINJAU & KONFIRMASI --}}
            @if ($step === 3)
                @php
                    $mappedFields = collect($this->schemaFields)->filter(fn ($meta, $key) => filled($mapping[$key] ?? null));
                @endphp
                <div class="tc-imp-form">
                    <div class="tc-imp-banner tc-imp-banner--info">
                        <span>File: <strong>{{ $originalFileName }}</strong> — terdeteksi <strong>{{ number_format($detectedRows, 0, ',', '.') }}</strong> baris data.</span>
                        <span class="tc-imp-banner-sub">Menampilkan maksimal 10 baris pertama.</span>
                    </div>

                    {{-- Tampilan Desktop: Tabel penuh --}}
                    <div class="tc-imp-desktop-only tc-imp-table-wrap">
                        <table class="tc-imp-table">
                            <thead>
                                <tr>
                                    @foreach ($mappedFields as $key => $meta)
                                        <th>{{ $meta['label'] }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($previewRows as $previewRow)
                                    <tr>
                                        @foreach ($mappedFields as $key => $meta)
                                            <td>{{ $previewRow[$mapping[$key]] ?? '-' }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ max(1, $mappedFields->count()) }}" class="tc-imp-empty-cell">
                                            Tidak ada baris data untuk dipratinjau.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Tampilan Mobile: Kartu tanpa geser samping --}}
                    <div class="tc-imp-mobile-only tc-imp-cards">
                        @forelse ($previewRows as $idx => $previewRow)
                            <article class="tc-imp-preview-card">
                                <div class="tc-imp-preview-card-head">
                                    <span>Baris #{{ $idx + 1 }}</span>
                                </div>
                                <dl class="tc-imp-dl">
                                    @foreach ($mappedFields as $key => $meta)
                                        <div class="tc-imp-dl-row">
                                            <dt>{{ $meta['label'] }}</dt>
                                            <dd>{{ $previewRow[$mapping[$key]] ?? '-' }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </article>
                        @empty
                            <div class="tc-imp-empty">
                                Tidak ada baris data untuk dipratinjau.
                            </div>
                        @endforelse
                    </div>

                    <div class="tc-imp-dup-box">
                        <label for="dup-mode" class="tc-imp-label">
                            <span>Penanganan Duplikat (username PPPoE atau WA + nama)</span>
                        </label>
                        <select id="dup-mode" wire:model="duplicateMode" class="tc-imp-select">
                            @foreach (\App\Enums\ImportDuplicateMode::options() as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tc-imp-actions">
                        <div class="tc-imp-actions-pair">
                            <button type="button" wire:click="$set('step', 2)" class="tc-imp-btn tc-imp-btn--secondary">
                                Kembali
                            </button>
                            <button type="button" wire:click="resetWizard" class="tc-imp-btn tc-imp-btn--secondary">
                                Batal
                            </button>
                        </div>
                        <button type="button" wire:click="confirmImport" wire:loading.attr="disabled" wire:target="confirmImport" class="tc-imp-btn tc-imp-btn--primary">
                            <x-filament::icon icon="heroicon-o-check" class="tc-imp-icon" />
                            <span>Konfirmasi &amp; Proses ke Antrean</span>
                        </button>
                    </div>
                </div>
            @endif
        </section>

        {{-- Riwayat Impor Terakhir --}}
        <section class="tc-imp-card" @if ($this->hasActiveBatch) wire:poll.4s @endif>
            <div class="tc-imp-head">
                <div>
                    <h2 class="tc-imp-title">Riwayat Impor Terakhir</h2>
                    <p class="tc-imp-subtitle">
                        Pantau status proses impor batch dan unduh daftar baris gagal bila diperlukan.
                    </p>
                </div>
                <span class="tc-imp-worker-chip">Worker: <code>php artisan queue:work</code></span>
            </div>

            {{-- Tampilan Desktop: Tabel riwayat penuh --}}
            <div class="tc-imp-desktop-only tc-imp-table-wrap">
                <table class="tc-imp-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File</th>
                            <th>Status</th>
                            <th class="is-num">Total</th>
                            <th class="is-num">Baru</th>
                            <th class="is-num">Diperbarui</th>
                            <th class="is-num">Dilewati</th>
                            <th class="is-num">Gagal</th>
                            <th class="is-num">Peringatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->recentBatches as $batch)
                            <tr>
                                <td class="tc-imp-muted">#{{ $batch->id }}</td>
                                <td>
                                    <div class="tc-imp-file-name">{{ $batch->file_name }}</div>
                                    <div class="tc-imp-file-meta">
                                        {{ $batch->created_at?->format('d M Y H:i') }} · {{ $batch->duplicate_mode?->label() }}
                                    </div>
                                    @if (! empty($batch->summary['fatal_error']))
                                        <div class="tc-imp-error-sm">{{ $batch->summary['fatal_error'] }}</div>
                                    @endif
                                    @if (! empty($batch->summary['warnings']))
                                        <details class="tc-imp-warn-details">
                                            <summary>Lihat peringatan ({{ $batch->warnings }})</summary>
                                            <ul>
                                                @foreach ($batch->summary['warnings'] as $warning)
                                                    <li>{{ $warning }}</li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                </td>
                                <td>
                                    <x-filament::badge :color="$batch->status->color()">
                                        {{ $batch->status->label() }}
                                    </x-filament::badge>
                                </td>
                                <td class="is-num">{{ number_format($batch->total, 0, ',', '.') }}</td>
                                <td class="is-num is-success">{{ number_format($batch->success, 0, ',', '.') }}</td>
                                <td class="is-num is-info">{{ number_format($batch->updated, 0, ',', '.') }}</td>
                                <td class="is-num tc-imp-muted">{{ number_format($batch->skipped, 0, ',', '.') }}</td>
                                <td class="is-num is-danger">{{ number_format($batch->failed, 0, ',', '.') }}</td>
                                <td class="is-num is-warn">{{ number_format($batch->warnings, 0, ',', '.') }}</td>
                                <td>
                                    @if ($batch->error_report_path)
                                        <a href="{{ route('admin.downloads.import-errors', $batch) }}" class="tc-imp-dl-btn">
                                            <x-filament::icon icon="heroicon-o-arrow-down-tray" class="tc-imp-icon-sm" />
                                            <span>Baris Gagal</span>
                                        </a>
                                    @else
                                        <span class="tc-imp-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="tc-imp-empty-cell">
                                    Belum ada riwayat impor pelanggan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tampilan Mobile: Kartu batch tanpa geser samping --}}
            <div class="tc-imp-mobile-only tc-imp-cards">
                @forelse ($this->recentBatches as $batch)
                    <article class="tc-imp-batch-card">
                        <div class="tc-imp-batch-head">
                            <div class="tc-imp-batch-title-wrap">
                                <div class="tc-imp-file-name">{{ $batch->file_name }}</div>
                                <div class="tc-imp-file-meta">
                                    #{{ $batch->id }} · {{ $batch->created_at?->format('d M Y H:i') }} · {{ $batch->duplicate_mode?->label() }}
                                </div>
                            </div>
                            <x-filament::badge :color="$batch->status->color()">
                                {{ $batch->status->label() }}
                            </x-filament::badge>
                        </div>

                        <div class="tc-imp-stat-grid">
                            <div class="tc-imp-stat">
                                <span class="tc-imp-stat-k">Total</span>
                                <span class="tc-imp-stat-v">{{ number_format($batch->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="tc-imp-stat">
                                <span class="tc-imp-stat-k">Baru</span>
                                <span class="tc-imp-stat-v is-success">{{ number_format($batch->success, 0, ',', '.') }}</span>
                            </div>
                            <div class="tc-imp-stat">
                                <span class="tc-imp-stat-k">Diperbarui</span>
                                <span class="tc-imp-stat-v is-info">{{ number_format($batch->updated, 0, ',', '.') }}</span>
                            </div>
                            <div class="tc-imp-stat">
                                <span class="tc-imp-stat-k">Dilewati</span>
                                <span class="tc-imp-stat-v">{{ number_format($batch->skipped, 0, ',', '.') }}</span>
                            </div>
                            <div class="tc-imp-stat">
                                <span class="tc-imp-stat-k">Gagal</span>
                                <span class="tc-imp-stat-v is-danger">{{ number_format($batch->failed, 0, ',', '.') }}</span>
                            </div>
                            <div class="tc-imp-stat">
                                <span class="tc-imp-stat-k">Peringatan</span>
                                <span class="tc-imp-stat-v is-warn">{{ number_format($batch->warnings, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if (! empty($batch->summary['fatal_error']))
                            <div class="tc-imp-error-sm">{{ $batch->summary['fatal_error'] }}</div>
                        @endif

                        @if (! empty($batch->summary['warnings']))
                            <details class="tc-imp-warn-details">
                                <summary>Lihat peringatan ({{ $batch->warnings }})</summary>
                                <ul>
                                    @foreach ($batch->summary['warnings'] as $warning)
                                        <li>{{ $warning }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif

                        @if ($batch->error_report_path)
                            <div class="tc-imp-batch-foot">
                                <a href="{{ route('admin.downloads.import-errors', $batch) }}" class="tc-imp-dl-btn tc-imp-dl-btn--block">
                                    <x-filament::icon icon="heroicon-o-arrow-down-tray" class="tc-imp-icon-sm" />
                                    <span>Unduh Baris Gagal</span>
                                </a>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="tc-imp-empty">
                        <x-filament::icon icon="heroicon-o-clock" class="tc-imp-empty-icon" />
                        <div class="tc-imp-empty-title">Belum ada riwayat impor</div>
                        <p class="tc-imp-empty-text">Setelah Anda mengunggah dan mengonfirmasi file pelanggan, status batch akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
