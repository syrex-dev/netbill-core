<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label for="vchFrom" class="block text-xs text-gray-500">Dari Tanggal</label>
                    <input id="vchFrom" type="date" wire:model.live="fromDate" class="mt-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                </div>
                <div>
                    <label for="vchTo" class="block text-xs text-gray-500">Sampai Tanggal</label>
                    <input id="vchTo" type="date" wire:model.live="toDate" class="mt-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                </div>
            </div>
        </x-filament::section>

        @php $r = $this->report; @endphp

        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Total Dibuat / Stok</div>
                <div class="mt-1 text-xl font-bold">{{ $r['total_generated'] }} <span class="text-sm font-normal text-info-600">({{ $r['total_available'] }} tersedia)</span></div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Terjual / Terpakai</div>
                <div class="mt-1 text-xl font-bold text-success-600">{{ $r['total_sold'] }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Pendapatan Bersih Pemilik</div>
                <div class="mt-1 text-xl font-bold text-primary-600">{{ \App\Support\Money::formatRupiah($r['net_owner_revenue']) }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Margin Reseller / Kedaluwarsa</div>
                <div class="mt-1 text-xl font-bold">{{ \App\Support\Money::formatRupiah($r['reseller_margin']) }} <span class="text-xs font-normal text-warning-600">({{ $r['total_expired'] }} exp)</span></div>
            </div>
        </div>

        <x-filament::section>
            <x-slot name="heading">Ringkasan per Paket Voucher</x-slot>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Paket</th>
                            <th class="px-3 py-2 text-right">Stok Tersedia</th>
                            <th class="px-3 py-2 text-right">Terjual</th>
                            <th class="px-3 py-2 text-right">Nilai Jual</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($r['by_package'] as $pkg)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $pkg->name }}</td>
                                <td class="px-3 py-2 text-right">{{ $pkg->available_count }}</td>
                                <td class="px-3 py-2 text-right">{{ $pkg->sold_count }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\Money::formatRupiah((int) ($pkg->revenue_total ?? 0)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Belum ada paket voucher.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Penjualan per Reseller</x-slot>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Reseller</th>
                            <th class="px-3 py-2 text-right">Terjual</th>
                            <th class="px-3 py-2 text-right">Setoran ke Pemilik</th>
                            <th class="px-3 py-2 text-right">Komisi Reseller</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($r['by_reseller'] as $res)
                            @php
                                $resellerTotal = (int) ($res->reseller_total ?? 0);
                                $retailTotal = (int) ($res->retail_total ?? 0);
                            @endphp
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $res->name }}</td>
                                <td class="px-3 py-2 text-right">{{ $res->sold_count }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\Money::formatRupiah($resellerTotal) }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\Money::formatRupiah(max(0, $retailTotal - $resellerTotal)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Belum ada reseller voucher.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
