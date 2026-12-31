<x-filament-panels::page>
    @php
        $user = auth()->user();
        $canFinance = $user?->can('reports.finance') ?? false;
        $canArrears = ($user?->can('reports.arrears') ?? false) || $canFinance;
        $canDeposits = ($user?->can('reports.own_deposit') ?? false) || $canFinance;
    @endphp

    <div class="space-y-6">
        {{-- Tabs (single-row scrollable on mobile) --}}
        <div class="tc-report-tabs">
            @if ($canFinance)
                <x-filament::button
                    size="sm"
                    :color="$activeTab === 'profit_loss' ? 'primary' : 'gray'"
                    wire:click="$set('activeTab', 'profit_loss')"
                >
                    Laba Rugi Bulanan
                </x-filament::button>
            @endif
            @if ($canArrears)
                <x-filament::button
                    size="sm"
                    :color="$activeTab === 'arrears' ? 'primary' : 'gray'"
                    wire:click="$set('activeTab', 'arrears')"
                >
                    Tunggakan
                </x-filament::button>
            @endif
            @if ($canFinance)
                <x-filament::button
                    size="sm"
                    :color="$activeTab === 'revenue' ? 'primary' : 'gray'"
                    wire:click="$set('activeTab', 'revenue')"
                >
                    Pemasukan per Wilayah &amp; Paket
                </x-filament::button>
            @endif
            @if ($canDeposits)
                <x-filament::button
                    size="sm"
                    :color="$activeTab === 'deposits' ? 'primary' : 'gray'"
                    wire:click="$set('activeTab', 'deposits')"
                >
                    {{ $canFinance ? 'Setoran Kolektor' : 'Setoran Saya' }}
                </x-filament::button>
            @endif
        </div>

        {{-- LABA RUGI --}}
        @if ($activeTab === 'profit_loss' && $canFinance)
            @php $pl = $this->profitLossData; @endphp
            <x-filament::section>
                <x-slot name="heading">Laporan Laba Rugi Bulanan</x-slot>
                <x-slot name="headerEnd">
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="month"
                            wire:model.live="month"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                        />
                        <x-filament::button tag="a" size="sm" color="gray" href="{{ route('admin.downloads.reports.profit-loss', ['format' => 'xlsx', 'month' => $month]) }}">
                            Excel
                        </x-filament::button>
                        <x-filament::button tag="a" size="sm" color="danger" href="{{ route('admin.downloads.reports.profit-loss', ['format' => 'pdf', 'month' => $month]) }}">
                            PDF
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-lg border border-success-200 bg-success-50 p-4 dark:border-success-900 dark:bg-success-950/40">
                        <div class="text-xs font-medium text-success-700 dark:text-success-300">Total Pemasukan ({{ $pl['payment_count'] }} transaksi)</div>
                        <div class="mt-1 text-xl font-bold text-success-900 dark:text-success-100">{{ \App\Support\Money::formatRupiah($pl['income']) }}</div>
                    </div>
                    <div class="rounded-lg border border-danger-200 bg-danger-50 p-4 dark:border-danger-900 dark:bg-danger-950/40">
                        <div class="text-xs font-medium text-danger-700 dark:text-danger-300">Total Pengeluaran</div>
                        <div class="mt-1 text-xl font-bold text-danger-900 dark:text-danger-100">{{ \App\Support\Money::formatRupiah($pl['total_expenses']) }}</div>
                    </div>
                    <div class="rounded-lg border border-sky-200 bg-sky-50 p-4 dark:border-sky-900 dark:bg-sky-950/40">
                        <div class="text-xs font-medium text-sky-700 dark:text-sky-300">Laba / Rugi Bersih</div>
                        <div class="mt-1 text-xl font-bold text-sky-900 dark:text-sky-100">{{ \App\Support\Money::formatRupiah($pl['net_profit']) }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Kategori Pengeluaran</th>
                                <th class="px-3 py-2 text-right font-semibold">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($pl['expenses_by_category'] as $row)
                                <tr>
                                    <td class="px-3 py-2">{{ $row['category'] }}</td>
                                    <td class="px-3 py-2 text-right font-medium">{{ \App\Support\Money::formatRupiah($row['amount']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-3 py-4 text-center text-gray-500">Belum ada pengeluaran pada bulan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TUNGGAKAN --}}
        @if ($activeTab === 'arrears' && $canArrears)
            @php $ar = $this->arrearsData; @endphp
            <x-filament::section>
                <x-slot name="heading">Laporan Tunggakan ({{ $ar['count'] }} tagihan · {{ \App\Support\Money::formatRupiah($ar['total_arrears']) }})</x-slot>
                <x-slot name="headerEnd">
                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            wire:model.live="areaId"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                        >
                            <option value="">Semua wilayah</option>
                            @foreach ($this->areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }}</option>
                            @endforeach
                        </select>
                        <x-filament::button tag="a" size="sm" color="gray" href="{{ route('admin.downloads.reports.arrears', array_filter(['format' => 'xlsx', 'area_id' => $areaId])) }}">
                            Excel
                        </x-filament::button>
                        <x-filament::button tag="a" size="sm" color="danger" href="{{ route('admin.downloads.reports.arrears', array_filter(['format' => 'pdf', 'area_id' => $areaId])) }}">
                            PDF
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Tagihan</th>
                                <th class="px-3 py-2 text-left font-semibold">Pelanggan</th>
                                <th class="px-3 py-2 text-left font-semibold">Wilayah</th>
                                <th class="px-3 py-2 text-left font-semibold">Jatuh Tempo</th>
                                <th class="px-3 py-2 text-right font-semibold">Telat</th>
                                <th class="px-3 py-2 text-right font-semibold">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($ar['rows'] as $row)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $row['number'] }}</td>
                                    <td class="px-3 py-2">{{ $row['customer'] }} <span class="text-xs text-gray-500">({{ $row['phone'] }})</span></td>
                                    <td class="px-3 py-2">{{ $row['area'] }}</td>
                                    <td class="px-3 py-2">{{ $row['due_date'] }}</td>
                                    <td class="px-3 py-2 text-right text-danger-600">{{ $row['days_overdue'] }} hari</td>
                                    <td class="px-3 py-2 text-right font-semibold">{{ \App\Support\Money::formatRupiah($row['remaining']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada tunggakan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- PEMASUKAN PER WILAYAH & PAKET --}}
        @if ($activeTab === 'revenue' && $canFinance)
            @php $rev = $this->revenueData; @endphp
            <x-filament::section>
                <x-slot name="heading">Pemasukan per Wilayah &amp; Paket ({{ \App\Support\Money::formatRupiah($rev['grand_total']) }})</x-slot>
                <x-slot name="headerEnd">
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="month"
                            wire:model.live="month"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                        />
                        <x-filament::button tag="a" size="sm" color="gray" href="{{ route('admin.downloads.reports.revenue', ['format' => 'xlsx', 'month' => $month]) }}">
                            Excel
                        </x-filament::button>
                        <x-filament::button tag="a" size="sm" color="danger" href="{{ route('admin.downloads.reports.revenue', ['format' => 'pdf', 'month' => $month]) }}">
                            PDF
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="overflow-x-auto">
                        <h4 class="mb-2 text-sm font-semibold">Berdasarkan Wilayah</h4>
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Wilayah</th>
                                    <th class="px-3 py-2 text-right">Transaksi</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($rev['by_area'] as $r)
                                    <tr>
                                        <td class="px-3 py-2">{{ $r['name'] }}</td>
                                        <td class="px-3 py-2 text-right">{{ $r['count'] }}</td>
                                        <td class="px-3 py-2 text-right font-semibold">{{ \App\Support\Money::formatRupiah($r['total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">Belum ada pemasukan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="overflow-x-auto">
                        <h4 class="mb-2 text-sm font-semibold">Berdasarkan Paket</h4>
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Paket</th>
                                    <th class="px-3 py-2 text-right">Transaksi</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($rev['by_package'] as $r)
                                    <tr>
                                        <td class="px-3 py-2">{{ $r['name'] }}</td>
                                        <td class="px-3 py-2 text-right">{{ $r['count'] }}</td>
                                        <td class="px-3 py-2 text-right font-semibold">{{ \App\Support\Money::formatRupiah($r['total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">Belum ada pemasukan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- SETORAN KOLEKTOR --}}
        @if ($activeTab === 'deposits' && $canDeposits)
            @php $dep = $this->depositsData; @endphp
            <x-filament::section>
                <x-slot name="heading">Setoran Tunai Kolektor ({{ \App\Support\Money::formatRupiah($dep['grand_total']) }})</x-slot>
                <x-slot name="headerEnd">
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="date" wire:model.live="depositFrom" class="rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        <span class="text-xs text-gray-500">s/d</span>
                        <input type="date" wire:model.live="depositTo" class="rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        <x-filament::button tag="a" size="sm" color="gray" href="{{ route('admin.downloads.reports.collector-deposits', ['format' => 'xlsx', 'from' => $depositFrom, 'to' => $depositTo]) }}">
                            Excel
                        </x-filament::button>
                        <x-filament::button tag="a" size="sm" color="danger" href="{{ route('admin.downloads.reports.collector-deposits', ['format' => 'pdf', 'from' => $depositFrom, 'to' => $depositTo]) }}">
                            PDF
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold">Kolektor / Penerima</th>
                            <th class="px-3 py-2 text-right font-semibold">Transaksi Tunai</th>
                            <th class="px-3 py-2 text-right font-semibold">Total Setoran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($dep['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2">{{ $row['collector'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['count'] }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ \App\Support\Money::formatRupiah($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">Belum ada pembayaran tunai pada rentang tanggal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
