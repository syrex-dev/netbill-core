<x-filament-panels::page>
    <div class="space-y-6" x-on:keydown.escape.window="@if ($editingCollectorId !== null) $wire.closeCommissionModal() @endif">
        <x-filament::section>
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label for="comFrom" class="block text-xs text-gray-500">Dari Tanggal</label>
                    <input id="comFrom" type="date" wire:model.live="fromDate" class="mt-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                </div>
                <div>
                    <label for="comTo" class="block text-xs text-gray-500">Sampai Tanggal</label>
                    <input id="comTo" type="date" wire:model.live="toDate" class="mt-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Komisi Kolektor (Penagihan Tunai Door-to-Door)</x-slot>
            <x-slot name="description">Klik <strong>Atur Komisi</strong> di tiap kolektor untuk memilih nominal langsung (mis. <strong>Rp 5.000 / transaksi</strong> atau <strong>Rp 100.000 / bulan</strong>) atau persentase (%).</x-slot>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Kolektor</th>
                            <th class="px-3 py-2 text-right">Kwitansi Tunai</th>
                            <th class="px-3 py-2 text-right">Total Tertagih</th>
                            <th class="px-3 py-2 text-left">Skema Komisi</th>
                            <th class="px-3 py-2 text-right">Komisi Kolektor</th>
                            <th class="px-3 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->collectorRows as $row)
                            <tr wire:key="col-com-{{ $row['id'] }}">
                                <td class="px-3 py-2.5 font-medium">{{ $row['name'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ $row['count'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ \App\Support\Money::formatRupiah($row['collected']) }}</td>
                                <td class="px-3 py-2.5">
                                    <span style="display: inline-flex; padding: 0.16rem 0.55rem; border-radius: 999px; font-size: 0.74rem; font-weight: 600; background: var(--tc-primary-bg, #f0f9ff); border: 1px solid var(--tc-primary-border, #7dd3fc); color: var(--tc-primary-text, #0c4a6e); white-space: nowrap;">
                                        {{ $row['rate_label'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-right font-bold text-primary-600">{{ \App\Support\Money::formatRupiah($row['commission']) }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    <button
                                        type="button"
                                        wire:click="openCommissionModal({{ $row['id'] }})"
                                        class="tc-ms-btn tc-ms-btn--secondary tc-ms-btn--sm"
                                    >
                                        Atur Komisi
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Belum ada akun kolektor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Komisi / Margin Reseller Voucher Hotspot</x-slot>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Reseller</th>
                            <th class="px-3 py-2 text-right">Voucher Terjual</th>
                            <th class="px-3 py-2 text-right">Nilai Jual Eceran</th>
                            <th class="px-3 py-2 text-right">Setoran ke Pemilik</th>
                            <th class="px-3 py-2 text-right">Komisi Reseller</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->resellerRows as $row)
                            <tr>
                                <td class="px-3 py-2.5 font-medium">{{ $row['name'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ $row['sold'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ \App\Support\Money::formatRupiah($row['retail']) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ \App\Support\Money::formatRupiah($row['reseller_due']) }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-success-600">{{ \App\Support\Money::formatRupiah($row['commission']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada reseller voucher.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        {{-- Modal Atur Komisi Kolektor (Rupiah langsung atau %) --}}
        @if ($editingCollectorId !== null)
            <div class="tc-ms-backdrop" wire:click.self="closeCommissionModal" role="dialog" aria-modal="true" aria-label="Atur Komisi Kolektor">
                <div class="tc-ms-modal">
                    <div class="tc-ms-modal-head">
                        <div>
                            <h3 class="tc-ms-modal-title">Atur Komisi: {{ $editingCollectorName }}</h3>
                            <p class="tc-ms-modal-sub">Pilih cara hitung paling praktis — nominal rupiah langsung atau persen.</p>
                        </div>
                        <button type="button" class="tc-ms-close" wire:click="closeCommissionModal" aria-label="Tutup">&times;</button>
                    </div>

                    <div class="tc-ms-field">
                        <label for="editComType" class="tc-ms-label">Cara Hitung Komisi</label>
                        <select id="editComType" wire:model.live="editCommissionType" class="tc-ms-select">
                            <option value="fixed_per_tx">Nominal Rupiah per Transaksi (mis. Rp 5.000 / bayar)</option>
                            <option value="fixed_monthly">Nominal Tetap per Bulan / Flat (mis. Rp 100.000 / bulan)</option>
                            <option value="percent">Persentase (%) dari Tunai Tertagih</option>
                        </select>
                    </div>

                    @if (in_array($editCommissionType, ['fixed_per_tx', 'fixed_monthly'], true))
                        <div class="tc-ms-field">
                            <label for="editComFixed" class="tc-ms-label">
                                {{ $editCommissionType === 'fixed_monthly' ? 'Nominal Flat per Bulan (Rp)' : 'Nominal per Transaksi (Rp)' }}
                            </label>
                            <input
                                id="editComFixed"
                                type="number"
                                min="0"
                                step="500"
                                wire:model.live="editFixedAmount"
                                placeholder="5000"
                                class="tc-ms-input"
                            />
                            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.35rem;">
                                @php
                                    $quickAmounts = $editCommissionType === 'fixed_monthly'
                                        ? [100000, 150000, 200000, 300000, 500000]
                                        : [2000, 5000, 10000, 15000, 20000];
                                @endphp
                                @foreach ($quickAmounts as $amt)
                                    <button
                                        type="button"
                                        wire:click="applyQuickAmount({{ $amt }})"
                                        class="tc-ms-chip {{ (int) $editFixedAmount === $amt ? 'is-active' : '' }}"
                                    >
                                        {{ \App\Support\Money::formatRupiah($amt) }}
                                    </button>
                                @endforeach
                            </div>
                            <span style="font-size: 0.74rem; color: var(--tc-text-soft, #64748b); margin-top: 0.25rem;">
                                @if ($editCommissionType === 'fixed_monthly')
                                    Kolektor menerima nominal tetap <strong>{{ \App\Support\Money::formatRupiah((int) $editFixedAmount) }}</strong> per periode.
                                @else
                                    Contoh: 20 pembayaran tunai &times; {{ \App\Support\Money::formatRupiah((int) $editFixedAmount) }} = <strong>{{ \App\Support\Money::formatRupiah((int) $editFixedAmount * 20) }}</strong>.
                                @endif
                            </span>
                        </div>
                    @else
                        <div class="tc-ms-field">
                            <label for="editComPct" class="tc-ms-label">Persentase Komisi (%)</label>
                            <input id="editComPct" type="number" min="0" max="50" wire:model.live="editPercent" class="tc-ms-input" />
                        </div>
                    @endif

                    <div class="tc-ms-modal-actions">
                        <button type="button" class="tc-ms-btn tc-ms-btn--secondary" wire:click="closeCommissionModal">
                            Batal
                        </button>
                        <button type="button" class="tc-ms-btn tc-ms-btn--primary" wire:click="saveCommission" wire:loading.attr="disabled">
                            Simpan Komisi
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
