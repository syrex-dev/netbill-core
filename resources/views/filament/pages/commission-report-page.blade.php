<x-filament-panels::page>
    <div class="space-y-6">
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
            <x-slot name="description">Persentase komisi diatur per akun kolektor pada menu <strong>Pengguna &amp; Peran</strong>.</x-slot>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Kolektor</th>
                            <th class="px-3 py-2 text-right">Kwitansi Tunai</th>
                            <th class="px-3 py-2 text-right">Total Tagihan Tertagih</th>
                            <th class="px-3 py-2 text-right">Tarif Komisi</th>
                            <th class="px-3 py-2 text-right">Komisi Kolektor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->collectorRows as $row)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $row['name'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['count'] }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\Money::formatRupiah($row['collected']) }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['percent'] }}%</td>
                                <td class="px-3 py-2 text-right font-bold text-primary-600">{{ \App\Support\Money::formatRupiah($row['commission']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada akun kolektor.</td></tr>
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
                                <td class="px-3 py-2 font-medium">{{ $row['name'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['sold'] }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\Money::formatRupiah($row['retail']) }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\Money::formatRupiah($row['reseller_due']) }}</td>
                                <td class="px-3 py-2 text-right font-bold text-success-600">{{ \App\Support\Money::formatRupiah($row['commission']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada reseller voucher.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
