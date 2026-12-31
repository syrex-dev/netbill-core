<x-filament-panels::page>
    <div
        class="space-y-5"
        @if ($this->currentRouter && $pollInterval > 0)
            wire:poll.{{ $pollInterval }}s.visible="refreshLive"
        @endif
    >
        {{-- Baris Kontrol Router & Interval Refresh --}}
        <x-filament::section>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:max-w-xl">
                    <div>
                        <label for="monitorRouterSelect" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                            Router MikroTik
                        </label>
                        <select
                            id="monitorRouterSelect"
                            wire:model.live="routerId"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                        >
                            <option value="">-- Pilih router --</option>
                            @foreach ($this->routers as $router)
                                <option value="{{ $router->id }}">
                                    {{ $router->name }} ({{ $router->host }}) · {{ $router->formatted_status }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pollIntervalSelect" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">
                            Auto-Refresh (hanya saat tab aktif)
                        </label>
                        <select
                            id="pollIntervalSelect"
                            wire:model.live="pollInterval"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                        >
                            <option value="0">Dijeda (Manual)</option>
                            <option value="5">Tiap 5 detik</option>
                            <option value="10">Tiap 10 detik (Disarankan)</option>
                            <option value="30">Tiap 30 detik</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge :color="$this->isSimulationMode ? 'info' : 'success'">
                        {{ $this->isSimulationMode ? 'Mode Simulasi' : 'Router Asli' }}
                    </x-filament::badge>
                    @if ($this->currentRouter)
                        <x-filament::badge :color="$this->currentRouter->read_only ? 'warning' : 'danger'">
                            {{ $this->currentRouter->read_only ? 'Baca Saja' : 'Baca + Tulis' }}
                        </x-filament::badge>
                    @endif
                    <x-filament::button
                        type="button"
                        size="sm"
                        icon="heroicon-o-arrow-path"
                        wire:click="pollNow"
                        wire:loading.attr="disabled"
                        :disabled="! $this->currentRouter"
                    >
                        Ambil Snapshot
                    </x-filament::button>
                    <x-filament::button
                        type="button"
                        size="sm"
                        color="gray"
                        icon="heroicon-o-archive-box-arrow-down"
                        wire:click="backupNow"
                        wire:loading.attr="disabled"
                        :disabled="! $this->currentRouter"
                    >
                        Backup
                    </x-filament::button>
                </div>
            </div>
            @if ($liveUpdatedAt)
                <div class="mt-2 text-[11px] text-gray-500">
                    Pembaruan live terakhir: <strong>{{ $liveUpdatedAt }}</strong> · Riwayat grafik disimpan otomatis tiap 5 menit · Cek router &amp; Netwatch tiap 1 menit.
                </div>
            @endif
        </x-filament::section>

        @if ($this->currentRouter)
            @php
                $sys = $this->liveOverview['system'] ?? [];
                $health = $this->liveOverview['health'] ?? [];
                $overviewError = $this->liveOverview['error'] ?? null;
                $totalMem = (int) ($sys['total_memory'] ?? $this->currentRouter->last_total_memory ?? 0);
                $freeMem = (int) ($sys['free_memory'] ?? $this->currentRouter->last_free_memory ?? 0);
                $memPct = $totalMem > 0 ? round((($totalMem - $freeMem) / $totalMem) * 100) : null;
                $temp = collect($health)->first(fn ($h) => str_contains(strtolower($h['name']), 'temp'));
                $volt = collect($health)->first(fn ($h) => str_contains(strtolower($h['name']), 'volt') && (float) $h['value'] > 0);
            @endphp

            @if ($overviewError)
                <div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-800 dark:border-danger-800 dark:bg-danger-950/40 dark:text-danger-200">
                    <strong>Gagal membaca router:</strong> {{ $overviewError }}
                </div>
            @endif

            {{-- Resources & Health (Mobile-First 2 -> 3 -> 6 kolom) --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-[11px] text-gray-500">Status &amp; Board</div>
                    <div class="mt-1">
                        <x-filament::badge :color="match($this->currentRouter->last_status) { 'online' => 'success', 'simulated' => 'info', 'offline' => 'danger', default => 'gray' }">
                            {{ $this->currentRouter->formatted_status }}
                        </x-filament::badge>
                    </div>
                    <div class="mt-1 truncate text-[11px] text-gray-500">{{ $sys['board_name'] ?? $this->currentRouter->last_board_name ?? '-' }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-[11px] text-gray-500">CPU Load</div>
                    <div class="mt-1 text-xl font-bold">{{ $sys['cpu_load'] ?? $this->currentRouter->last_cpu_load ?? '-' }}%</div>
                    <div class="text-[11px] text-gray-500">{{ $sys['version'] ?? $this->currentRouter->last_routeros_version ?? '-' }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-[11px] text-gray-500">Memori</div>
                    <div class="mt-1 text-xl font-bold">{{ $memPct !== null ? $memPct.'%' : '-' }}</div>
                    <div class="text-[11px] text-gray-500">{{ $totalMem > 0 ? round(($totalMem - $freeMem) / 1048576).' / '.round($totalMem / 1048576).' MB' : '-' }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-[11px] text-gray-500">Suhu / Voltase</div>
                    <div class="mt-1 text-xl font-bold">{{ $temp ? $temp['value'].'°'.$temp['type'] : '-' }}</div>
                    <div class="text-[11px] text-gray-500">{{ $volt ? $volt['value'].' '.$volt['type'].' ('.$volt['name'].')' : 'Sensor voltase -' }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-[11px] text-gray-500">Uptime</div>
                    <div class="mt-1 truncate text-sm font-bold">{{ $sys['uptime'] ?? $this->currentRouter->last_uptime ?? '-' }}</div>
                    <div class="text-[11px] text-gray-500">Putus hari ini: {{ $this->summary['disconnects_today'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-[11px] text-gray-500">PPPoE Web</div>
                    <div class="mt-1 text-xl font-bold text-success-600">{{ $this->summary['online'] }} <span class="text-sm font-normal text-gray-400">/ {{ $this->summary['online'] + $this->summary['offline'] }}</span></div>
                    <div class="text-[11px] text-gray-500">Offline: {{ $this->summary['offline'] }}</div>
                </div>
            </div>

            {{-- Tab Horizontal Ramah HP --}}
            <div class="flex gap-2 overflow-x-auto pb-1 whitespace-nowrap">
                @foreach ([
                    'interfaces' => 'Interfaces & Grafik',
                    'ppp' => 'PPP Active & Secrets',
                    'queues' => 'Simple Queues',
                    'hotspot' => 'Hotspot Active',
                    'dhcp' => 'DHCP Leases',
                    'netwatch' => 'Netwatch AP/ODP',
                    'logs' => 'Log Router',
                    'ping' => 'Ping',
                    'events' => 'Riwayat Putus',
                    'alerts' => 'Peringatan ('.$this->alerts->count().')',
                    'backups' => 'Backup ('.$this->backups->count().')',
                ] as $key => $label)
                    <x-filament::button
                        size="sm"
                        :color="$activeTab === $key ? 'primary' : 'gray'"
                        wire:click="$set('activeTab', '{{ $key }}')"
                    >
                        {{ $label }}
                    </x-filament::button>
                @endforeach
            </div>

            {{-- TAB: Interfaces & Grafik --}}
            @if ($activeTab === 'interfaces')
                <x-filament::section>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold">Grafik Trafik Interface (Riwayat 5 Menit)</h3>
                            <p class="text-xs text-gray-500">24 sampel terakhir dari database (RX Download / TX Upload).</p>
                        </div>
                        @if (! empty($this->availableInterfaces))
                            <select
                                wire:model.live="selectedInterface"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                            >
                                @foreach ($this->availableInterfaces as $iface)
                                    <option value="{{ $iface }}">{{ $iface }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    @if (empty($this->trafficChart['points']))
                        <div class="py-6 text-center text-sm text-gray-500">
                            Belum ada sampel grafik. Klik <strong>Ambil Snapshot</strong> minimal 2 kali untuk mulai menampilkan grafik Mbps.
                        </div>
                    @else
                        <div class="mt-3 space-y-2">
                            <div class="flex flex-wrap items-center gap-4 text-xs text-gray-600 dark:text-gray-300">
                                <span class="inline-flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-full bg-sky-500"></span> RX (Download)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span> TX (Upload)</span>
                                <span class="text-gray-400">Skala maks: {{ $this->trafficChart['max_mbps'] }} Mbps</span>
                            </div>
                            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/60">
                                <svg viewBox="0 0 720 180" class="h-44 w-full min-w-[440px]" role="img" aria-label="Grafik Trafik Interface">
                                    <line x1="16" y1="16" x2="704" y2="16" stroke="currentColor" class="text-gray-200 dark:text-gray-700" stroke-dasharray="4 4" />
                                    <line x1="16" y1="90" x2="704" y2="90" stroke="currentColor" class="text-gray-200 dark:text-gray-700" stroke-dasharray="4 4" />
                                    <line x1="16" y1="164" x2="704" y2="164" stroke="currentColor" class="text-gray-300 dark:text-gray-600" />
                                    <polyline fill="none" stroke="#0ea5e9" stroke-width="2.5" points="{{ $this->trafficChart['rx_path'] }}" />
                                    <polyline fill="none" stroke="#10b981" stroke-width="2.5" points="{{ $this->trafficChart['tx_path'] }}" />
                                </svg>
                                <div class="mt-1 flex justify-between text-[10px] text-gray-500">
                                    <span>{{ $this->trafficChart['points'][0]['label'] ?? '' }}</span>
                                    <span>{{ $this->trafficChart['points'][count($this->trafficChart['points']) - 1]['label'] ?? '' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </x-filament::section>

                <x-filament::section>
                    <x-slot name="heading">Status Interface Live ({{ count($this->liveInterfaces) }})</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Interface</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-right">RX Total</th>
                                    <th class="px-3 py-2 text-right">TX Total</th>
                                    <th class="px-3 py-2 text-left">Komentar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->liveInterfaces as $if)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $if['name'] }} <span class="text-gray-400">({{ $if['type'] }})</span></td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$if['disabled'] ? 'gray' : ($if['running'] ? 'success' : 'warning')">
                                                {{ $if['disabled'] ? 'Nonaktif' : ($if['running'] ? 'Running' : 'Down') }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 text-right text-xs">{{ $this->formatBytes($if['rx_byte'] ?? 0) }}</td>
                                        <td class="px-3 py-2 text-right text-xs">{{ $this->formatBytes($if['tx_byte'] ?? 0) }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-500">{{ $if['comment'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Tidak ada data interface.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: PPP Active & Secrets --}}
            @if ($activeTab === 'ppp')
                <x-filament::section>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold">PPP Active &amp; Secrets ({{ count($this->livePppRows) }})</h3>
                            <p class="text-xs text-gray-500">Password secret PPPoE tidak pernah dibaca, dikirim, atau ditampilkan.</p>
                        </div>
                        <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari username / nama / IP..." class="w-full max-w-xs rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Profil</th>
                                    <th class="px-3 py-2 text-left">IP</th>
                                    <th class="px-3 py-2 text-left">Uptime</th>
                                    <th class="px-3 py-2 text-left">Terakhir Putus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->livePppRows as $row)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $row['username'] }}</td>
                                        <td class="px-3 py-2 text-xs">
                                            @if ($row['customer_id'])
                                                <a href="/admin/customers/{{ $row['customer_id'] }}" class="font-medium text-primary-600 hover:underline">{{ $row['customer_name'] }}</a>
                                                <span class="text-gray-400">({{ $row['customer_code'] }})</span>
                                            @else
                                                <span class="text-gray-400">Belum terhubung</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$row['disabled'] ? 'danger' : ($row['online'] ? 'success' : 'gray')">
                                                {{ $row['disabled'] ? 'Nonaktif' : ($row['online'] ? 'Online' : 'Offline') }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 text-xs">{{ $row['profile'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $row['ip'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $row['uptime'] }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-500">{{ $row['last_logged_out'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">Tidak ada data PPP.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Simple Queues --}}
            @if ($activeTab === 'queues')
                <x-filament::section>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-semibold">Simple Queues / Bandwidth ({{ count($this->liveQueues) }})</h3>
                        <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari queue / pelanggan / IP..." class="w-full max-w-xs rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Nama Queue</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">Target</th>
                                    <th class="px-3 py-2 text-left">Rate (Up/Down)</th>
                                    <th class="px-3 py-2 text-left">Max Limit</th>
                                    <th class="px-3 py-2 text-left">Bytes (Up/Down)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->liveQueues as $q)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $q['name'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $q['customer_name'] ?? '-' }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $q['target'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs font-semibold text-primary-600">{{ $q['rate'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $q['max_limit'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs text-gray-500">{{ $q['bytes'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada data Simple Queue.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Hotspot Active --}}
            @if ($activeTab === 'hotspot')
                <x-filament::section>
                    <x-slot name="heading">Hotspot Active ({{ count($this->liveHotspotActive) }})</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">User</th>
                                    <th class="px-3 py-2 text-left">IP</th>
                                    <th class="px-3 py-2 text-left">MAC</th>
                                    <th class="px-3 py-2 text-left">Uptime</th>
                                    <th class="px-3 py-2 text-right">In / Out</th>
                                    <th class="px-3 py-2 text-left">Server</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->liveHotspotActive as $hs)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $hs['user'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $hs['address'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs text-gray-500">{{ $hs['mac_address'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $hs['uptime'] }}</td>
                                        <td class="px-3 py-2 text-right text-xs">{{ $this->formatBytes($hs['bytes_in']) }} / {{ $this->formatBytes($hs['bytes_out']) }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $hs['server'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada pengguna hotspot aktif.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: DHCP Leases --}}
            @if ($activeTab === 'dhcp')
                <x-filament::section>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-semibold">DHCP Leases ({{ count($this->liveDhcpLeases) }})</h3>
                        <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari IP / hostname / MAC..." class="w-full max-w-xs rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">IP</th>
                                    <th class="px-3 py-2 text-left">MAC</th>
                                    <th class="px-3 py-2 text-left">Hostname</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Tipe</th>
                                    <th class="px-3 py-2 text-left">Komentar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->liveDhcpLeases as $dl)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $dl['address'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $dl['mac_address'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $dl['host_name'] ?: '-' }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $dl['status'] }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$dl['dynamic'] ? 'gray' : 'info'">
                                                {{ $dl['dynamic'] ? 'Dinamis' : 'Statis' }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 text-xs text-gray-500">{{ $dl['comment'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada DHCP lease.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Netwatch AP/ODP --}}
            @if ($activeTab === 'netwatch')
                <x-filament::section>
                    <x-slot name="heading">Netwatch — Status AP / ODP / Perangkat Penting ({{ count($this->liveNetwatch) }})</x-slot>
                    <x-slot name="description">Dicek otomatis tiap 1 menit. Jika ada host berstatus DOWN, peringatan dikirim ke WA/Telegram dengan cooldown anti-spam.</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Host</th>
                                    <th class="px-3 py-2 text-left">Nama / Komentar</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Sejak</th>
                                    <th class="px-3 py-2 text-left">Tipe</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->liveNetwatch as $nw)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $nw['host'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $nw['comment'] ?: '-' }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$nw['disabled'] ? 'gray' : (strtolower($nw['status']) === 'up' ? 'success' : (strtolower($nw['status']) === 'down' ? 'danger' : 'warning'))">
                                                {{ $nw['disabled'] ? 'Nonaktif' : strtoupper($nw['status']) }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 text-xs text-gray-500">{{ $nw['since'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $nw['type'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada host Netwatch di router ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Log Router --}}
            @if ($activeTab === 'logs')
                <x-filament::section>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-semibold">Log Router Terbaru ({{ count($this->liveRouterLogs) }})</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <select wire:model.live="logTopicFilter" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                                <option value="all">Semua Topik</option>
                                <option value="pppoe">PPPoE</option>
                                <option value="hotspot">Hotspot</option>
                                <option value="dhcp">DHCP</option>
                                <option value="system">System</option>
                                <option value="error">Error</option>
                                <option value="warning">Warning</option>
                            </select>
                            <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari pesan log..." class="w-48 rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800" />
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Topik</th>
                                    <th class="px-3 py-2 text-left">Pesan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->liveRouterLogs as $log)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs whitespace-nowrap">{{ $log['time'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs text-primary-600 whitespace-nowrap">{{ $log['topics'] }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $log['message'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">Tidak ada log yang cocok.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Ping dari Router --}}
            @if ($activeTab === 'ping')
                <x-filament::section>
                    <x-slot name="heading">Ping dari Router (Diagnostik Read-Only)</x-slot>
                    <x-slot name="description">Memerlukan policy opsional <code>test</code> pada user API router (<code>read,api,test</code>). Aplikasi hanya memanggil <code>/ping</code> (maks. 5 paket).</x-slot>
                    <form wire:submit="runPing" class="flex flex-wrap items-end gap-3">
                        <div class="w-full sm:w-64">
                            <label for="pingTarget" class="mb-1 block text-xs font-medium">Target IP / Hostname</label>
                            <input id="pingTarget" type="text" wire:model="pingTarget" placeholder="8.8.8.8" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800" />
                        </div>
                        <div class="w-24">
                            <label for="pingCount" class="mb-1 block text-xs font-medium">Jumlah</label>
                            <input id="pingCount" type="number" min="1" max="5" wire:model="pingCount" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800" />
                        </div>
                        <x-filament::button type="submit" icon="heroicon-o-signal" wire:loading.attr="disabled">
                            Jalankan Ping
                        </x-filament::button>
                    </form>

                    @if ($pingResult !== null)
                        <div class="mt-4 rounded-lg border p-3 text-sm {{ $pingResult['success'] ? 'border-success-300 bg-success-50 text-success-900 dark:border-success-800 dark:bg-success-950/30 dark:text-success-100' : 'border-danger-300 bg-danger-50 text-danger-800 dark:border-danger-800 dark:bg-danger-950/40 dark:text-danger-200' }}">
                            <strong>{{ $pingResult['message'] }}</strong>
                            @if (! empty($pingResult['data']['avg_rtt']))
                                <div class="mt-1 text-xs">Rata-rata RTT: {{ $pingResult['data']['avg_rtt'] }} · Packet Loss: {{ $pingResult['data']['packet_loss'] }}%</div>
                            @endif
                        </div>

                        @if (! empty($pingResult['data']['replies']))
                            <div class="mt-3 overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-800">
                                        <tr><th class="px-3 py-1.5 text-left">Seq</th><th class="px-3 py-1.5 text-left">Host</th><th class="px-3 py-1.5 text-left">Size</th><th class="px-3 py-1.5 text-left">TTL</th><th class="px-3 py-1.5 text-left">Time</th><th class="px-3 py-1.5 text-left">Status</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        @foreach ($pingResult['data']['replies'] as $rep)
                                            <tr>
                                                <td class="px-3 py-1.5">{{ $rep['seq'] }}</td>
                                                <td class="px-3 py-1.5 font-mono">{{ $rep['host'] }}</td>
                                                <td class="px-3 py-1.5">{{ $rep['size'] }}</td>
                                                <td class="px-3 py-1.5">{{ $rep['ttl'] }}</td>
                                                <td class="px-3 py-1.5 font-mono">{{ $rep['time'] }}</td>
                                                <td class="px-3 py-1.5">{{ $rep['status'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif
                </x-filament::section>
            @endif

            {{-- TAB: Riwayat Putus --}}
            @if ($activeTab === 'events')
                <x-filament::section>
                    <x-slot name="heading">Riwayat Tersambung / Putus Sesi PPPoE</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Peristiwa</th>
                                    <th class="px-3 py-2 text-left">IP Address</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->sessionEvents as $ev)
                                    <tr>
                                        <td class="px-3 py-2 text-xs">{{ $ev->occurred_at?->format('d M Y H:i:s') }}</td>
                                        <td class="px-3 py-2 font-medium">{{ $ev->customer?->name ?? '-' }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $ev->pppoe_username }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$ev->event === 'connected' ? 'success' : 'danger'">
                                                {{ $ev->event === 'connected' ? 'Tersambung' : 'Putus' }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $ev->ip_address ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada catatan perubahan sesi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Peringatan --}}
            @if ($activeTab === 'alerts')
                <x-filament::section>
                    <x-slot name="heading">Peringatan Otomatis (WA &amp; Telegram, Cooldown Anti-Spam)</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Jenis</th>
                                    <th class="px-3 py-2 text-left">Pesan</th>
                                    <th class="px-3 py-2 text-left">Kanal</th>
                                    <th class="px-3 py-2 text-left">Terkirim</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->alerts as $alert)
                                    <tr>
                                        <td class="px-3 py-2 text-xs">{{ $alert->created_at?->format('d M Y H:i') }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="match($alert->severity) { 'critical' => 'danger', 'warning' => 'warning', default => 'info' }">
                                                {{ match($alert->type) { 'router_offline' => 'Router Offline', 'mass_disconnect' => 'Putus Massal', 'router_recovered' => 'Router Pulih', 'netwatch_down' => 'Netwatch Down', 'netwatch_recovered' => 'Netwatch Pulih', default => $alert->type } }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 whitespace-pre-line text-xs">{{ $alert->message }}</td>
                                        <td class="px-3 py-2 text-xs">{{ strtoupper($alert->channel) }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $alert->notified ? 'Ya' : 'Tidak' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada peringatan tercatat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Backup Terenkripsi --}}
            @if ($activeTab === 'backups')
                <x-filament::section>
                    <x-slot name="heading">Riwayat Backup Konfigurasi Router (Privat &amp; Terenkripsi)</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Nama File</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-right">Ukuran</th>
                                    <th class="px-3 py-2 text-left">SHA-256</th>
                                    <th class="px-3 py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->backups as $backup)
                                    <tr>
                                        <td class="px-3 py-2 text-xs">{{ $backup->created_at?->format('d M Y H:i') }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $backup->filename }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$backup->status === 'success' ? 'success' : 'danger'">
                                                {{ $backup->status === 'success' ? ($backup->simulated ? 'Simulasi' : 'Berhasil') : 'Gagal' }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 text-right text-xs">{{ $this->formatBytes($backup->size_bytes) }}</td>
                                        <td class="px-3 py-2 font-mono text-xs text-gray-500">{{ $backup->checksum_sha256 ? substr($backup->checksum_sha256, 0, 12).'…' : '-' }}</td>
                                        <td class="px-3 py-2 text-right">
                                            @if ($backup->status === 'success')
                                                <a href="{{ route('admin.downloads.router-backup', $backup) }}" class="text-xs font-medium text-primary-600 hover:underline">Unduh (.rsc)</a>
                                            @else
                                                <span class="text-xs text-danger-600" title="{{ $backup->error_message }}">Gagal</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Belum ada backup konfigurasi router.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif
        @else
            <x-filament::section>
                <div class="py-8 text-center text-sm text-gray-500">Belum ada router terdaftar. Tambahkan router pada menu <strong>Router MikroTik</strong> terlebih dahulu.</div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
