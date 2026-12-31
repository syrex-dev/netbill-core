<x-filament-panels::page>
    <div
        class="space-y-5"
        @if ($this->currentRouter && $pollInterval > 0)
            wire:poll.{{ $pollInterval }}s.visible="refreshLive"
        @endif
    >
        {{-- Panel Kontrol Utama (Full-Width Seimbang) --}}
        <x-filament::section>
            <div class="tc-mon-toolbar">
                <div class="tc-mon-selectors">
                    <div>
                        <label for="monitorRouterSelect">Router MikroTik</label>
                        <select id="monitorRouterSelect" wire:model.live="routerId">
                            <option value="">-- Pilih router --</option>
                            @foreach ($this->routers as $router)
                                <option value="{{ $router->id }}">
                                    {{ $router->name }} ({{ $router->host }}) · {{ $router->formatted_status }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pollIntervalSelect">Auto-Refresh (hanya saat tab aktif)</label>
                        <select id="pollIntervalSelect" wire:model.live="pollInterval">
                            <option value="0">Dijeda (Manual)</option>
                            <option value="5">Tiap 5 detik</option>
                            <option value="10">Tiap 10 detik (Disarankan)</option>
                            <option value="30">Tiap 30 detik</option>
                        </select>
                    </div>
                </div>

                <div class="tc-mon-actions">
                    @if ($this->currentRouter)
                        <div x-data="{ copied: false }">
                            <x-filament::button
                                type="button"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-clipboard-document"
                                x-on:click="navigator.clipboard.writeText('{{ $this->currentRouter->winbox_address }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            >
                                <span x-show="!copied">Salin Winbox</span>
                                <span x-show="copied" x-cloak>Tersalin!</span>
                            </x-filament::button>
                        </div>
                        <x-filament::button
                            tag="a"
                            size="sm"
                            color="gray"
                            icon="heroicon-o-arrows-right-left"
                            href="{{ \App\Filament\Pages\RouterSyncPage::getUrl(['router' => $this->currentRouter->id]) }}"
                        >
                            Sinkron
                        </x-filament::button>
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

            <div class="tc-mon-statusbar">
                <div class="tc-mon-live-pill">
                    @php
                        $dotClass = match ($this->currentRouter?->last_status) {
                            'offline' => 'is-offline',
                            'simulated' => 'is-sim is-pulse',
                            default => $pollInterval > 0 ? 'is-pulse' : '',
                        };
                    @endphp
                    <span class="tc-mon-dot {{ $dotClass }}"></span>
                    <span>
                        {{ $pollInterval > 0 ? "LIVE ({$pollInterval}d)" : 'Dijeda' }}
                        @if ($liveUpdatedAt)
                            · Update {{ $liveUpdatedAt }}
                        @endif
                    </span>
                    <x-filament::badge size="sm" :color="$this->isSimulationMode ? 'info' : 'success'">
                        {{ $this->isSimulationMode ? 'Mode Simulasi' : 'Router Asli' }}
                    </x-filament::badge>
                    @if ($this->currentRouter)
                        <x-filament::badge size="sm" :color="$this->currentRouter->read_only ? 'warning' : 'danger'">
                            {{ $this->currentRouter->read_only ? 'Baca Saja' : 'Baca + Tulis' }}
                        </x-filament::badge>
                    @endif
                </div>
                <span>Riwayat grafik disimpan tiap 5 menit · Cek router &amp; Netwatch tiap 1 menit</span>
            </div>
        </x-filament::section>

        @if ($this->currentRouter)
            @php
                $sys = $this->liveOverview['system'] ?? [];
                $health = $this->liveOverview['health'] ?? [];
                $overviewError = $this->liveOverview['error'] ?? null;
                $cpu = (int) ($sys['cpu_load'] ?? $this->currentRouter->last_cpu_load ?? 0);
                $cpuColor = $cpu >= 80 ? '#ef4444' : ($cpu >= 50 ? '#f59e0b' : '#10b981');
                $totalMem = (int) ($sys['total_memory'] ?? $this->currentRouter->last_total_memory ?? 0);
                $freeMem = (int) ($sys['free_memory'] ?? $this->currentRouter->last_free_memory ?? 0);
                $memPct = $totalMem > 0 ? (int) round((($totalMem - $freeMem) / $totalMem) * 100) : 0;
                $memColor = $memPct >= 85 ? '#ef4444' : ($memPct >= 65 ? '#f59e0b' : '#0ea5e9');
                $temp = collect($health)->first(fn ($h) => str_contains(strtolower($h['name']), 'temp'));
                $tempVal = $temp ? (float) $temp['value'] : null;
                $tempColor = $tempVal === null ? 'inherit' : ($tempVal >= 70 ? '#ef4444' : ($tempVal >= 55 ? '#f59e0b' : '#10b981'));
                $volt = collect($health)->first(fn ($h) => str_contains(strtolower($h['name']), 'volt') && (float) $h['value'] > 0);
                $totalWeb = $this->summary['online'] + $this->summary['offline'];
                $onlinePct = $totalWeb > 0 ? (int) round(($this->summary['online'] / $totalWeb) * 100) : 0;
            @endphp

            @if ($overviewError)
                <div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-800">
                    <strong>Gagal membaca router:</strong> {{ $overviewError }}
                </div>
            @endif

            {{-- Resources & Health KPI Grid --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div class="tc-mon-kpi">
                    <div class="tc-mon-kpi-label">Status &amp; Board</div>
                    <div>
                        <x-filament::badge :color="match($this->currentRouter->last_status) { 'online' => 'success', 'simulated' => 'info', 'offline' => 'danger', default => 'gray' }">
                            {{ $this->currentRouter->formatted_status }}
                        </x-filament::badge>
                    </div>
                    <div class="tc-mon-kpi-sub">{{ $sys['board_name'] ?? $this->currentRouter->last_board_name ?? '-' }}</div>
                </div>

                <div class="tc-mon-kpi">
                    <div class="tc-mon-kpi-label">CPU Load</div>
                    <div class="tc-mon-kpi-value">{{ $cpu }}%</div>
                    <div class="tc-mon-meter"><div class="tc-mon-meter-bar" style="width: {{ min(100, $cpu) }}%; background-color: {{ $cpuColor }};"></div></div>
                    <div class="tc-mon-kpi-sub">{{ $sys['version'] ?? $this->currentRouter->last_routeros_version ?? '-' }}</div>
                </div>

                <div class="tc-mon-kpi">
                    <div class="tc-mon-kpi-label">Memori</div>
                    <div class="tc-mon-kpi-value">{{ $totalMem > 0 ? $memPct.'%' : '-' }}</div>
                    <div class="tc-mon-meter"><div class="tc-mon-meter-bar" style="width: {{ min(100, $memPct) }}%; background-color: {{ $memColor }};"></div></div>
                    <div class="tc-mon-kpi-sub">{{ $totalMem > 0 ? round(($totalMem - $freeMem) / 1048576).' / '.round($totalMem / 1048576).' MB' : '-' }}</div>
                </div>

                <div class="tc-mon-kpi">
                    <div class="tc-mon-kpi-label">Suhu / Voltase</div>
                    <div class="tc-mon-kpi-value" style="color: {{ $tempColor }};">{{ $temp ? $temp['value'].'°'.$temp['type'] : '-' }}</div>
                    <div class="tc-mon-kpi-sub">{{ $volt ? $volt['value'].' '.$volt['type'].' · Normal' : 'Voltase -' }}</div>
                </div>

                <div class="tc-mon-kpi">
                    <div class="tc-mon-kpi-label">Uptime</div>
                    <div class="tc-mon-kpi-value" style="font-size: 1rem;">{{ $sys['uptime'] ?? $this->currentRouter->last_uptime ?? '-' }}</div>
                    <div class="tc-mon-kpi-sub">Putus hari ini: {{ $this->summary['disconnects_today'] }}</div>
                </div>

                <div class="tc-mon-kpi">
                    <div class="tc-mon-kpi-label">PPPoE Web</div>
                    <div class="tc-mon-kpi-value" style="color: #10b981;">
                        {{ $this->summary['online'] }} <span style="font-size: 0.9rem; font-weight: 500; color: var(--tc-text-soft);">/ {{ $totalWeb }}</span>
                    </div>
                    <div class="tc-mon-meter"><div class="tc-mon-meter-bar" style="width: {{ $onlinePct }}%; background-color: #10b981;"></div></div>
                    <div class="tc-mon-kpi-sub">Offline: {{ $this->summary['offline'] }}</div>
                </div>
            </div>

            {{-- Navigasi Tab (wrap rapi di desktop, geser di HP) --}}
            <nav class="tc-mon-tabs" aria-label="Menu Monitoring Router">
                @foreach ([
                    ['key' => 'interfaces', 'label' => 'Interfaces & Grafik', 'count' => null],
                    ['key' => 'ppp', 'label' => 'PPP Active & Secrets', 'count' => null],
                    ['key' => 'queues', 'label' => 'Simple Queues', 'count' => null],
                    ['key' => 'hotspot', 'label' => 'Hotspot Active', 'count' => null],
                    ['key' => 'dhcp', 'label' => 'DHCP Leases', 'count' => null],
                    ['key' => 'netwatch', 'label' => 'Netwatch AP/ODP', 'count' => null],
                    ['key' => 'logs', 'label' => 'Log Router', 'count' => null],
                    ['key' => 'ping', 'label' => 'Ping', 'count' => null],
                    ['key' => 'events', 'label' => 'Riwayat Putus', 'count' => null],
                    ['key' => 'alerts', 'label' => 'Peringatan', 'count' => $this->alerts->count()],
                    ['key' => 'backups', 'label' => 'Backup', 'count' => $this->backups->count()],
                ] as $tab)
                    <button
                        type="button"
                        wire:click="$set('activeTab', '{{ $tab['key'] }}')"
                        class="tc-mon-tab {{ $activeTab === $tab['key'] ? 'is-active' : '' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        @if ($tab['count'] !== null)
                            <span class="tc-mon-tab-count">{{ $tab['count'] }}</span>
                        @endif
                    </button>
                @endforeach
            </nav>

            {{-- TAB: Interfaces & Grafik --}}
            @if ($activeTab === 'interfaces')
                <x-filament::section>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3>Grafik Trafik Interface (Riwayat 5 Menit)</h3>
                            <p class="text-xs text-gray-500">24 sampel terakhir dari database — RX (Download) &amp; TX (Upload).</p>
                        </div>
                        @if (! empty($this->availableInterfaces))
                            <div style="min-width: 200px;">
                                <select wire:model.live="selectedInterface">
                                    @foreach ($this->availableInterfaces as $iface)
                                        <option value="{{ $iface }}">{{ $iface }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    @if (empty($this->trafficChart['points']))
                        <div class="py-6 text-center text-sm text-gray-500">
                            Belum ada sampel grafik. Klik <strong>Ambil Snapshot</strong> minimal 2 kali untuk mulai menggambar grafik Mbps.
                        </div>
                    @else
                        <div class="mt-3 space-y-2">
                            <div class="tc-mon-stat-strip" style="margin-bottom: 0.4rem;">
                                <span class="tc-mon-chip"><span class="inline-block h-2.5 w-2.5 rounded-full bg-sky-500"></span> RX Terkini: <strong>{{ $this->trafficChart['latest_rx'] }} Mbps</strong></span>
                                <span class="tc-mon-chip"><span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span> TX Terkini: <strong>{{ $this->trafficChart['latest_tx'] }} Mbps</strong></span>
                                <span class="tc-mon-chip">Puncak: <strong>{{ $this->trafficChart['peak_mbps'] }} Mbps</strong></span>
                            </div>
                            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 p-3">
                                <svg viewBox="0 0 720 180" class="h-44 w-full min-w-[440px]" role="img" aria-label="Grafik Trafik Interface">
                                    <defs>
                                        <linearGradient id="tcRxGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#0ea5e9" stop-opacity="0.28" />
                                            <stop offset="100%" stop-color="#0ea5e9" stop-opacity="0" />
                                        </linearGradient>
                                        <linearGradient id="tcTxGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#10b981" stop-opacity="0.24" />
                                            <stop offset="100%" stop-color="#10b981" stop-opacity="0" />
                                        </linearGradient>
                                    </defs>
                                    <line x1="16" y1="16" x2="704" y2="16" stroke="currentColor" class="text-gray-200" stroke-dasharray="4 4" />
                                    <line x1="16" y1="90" x2="704" y2="90" stroke="currentColor" class="text-gray-200" stroke-dasharray="4 4" />
                                    <line x1="16" y1="164" x2="704" y2="164" stroke="currentColor" class="text-gray-300" />
                                    <polygon fill="url(#tcRxGrad)" points="{{ $this->trafficChart['rx_area'] }}" />
                                    <polygon fill="url(#tcTxGrad)" points="{{ $this->trafficChart['tx_area'] }}" />
                                    <polyline fill="none" stroke="#0ea5e9" stroke-width="2.5" stroke-linejoin="round" points="{{ $this->trafficChart['rx_path'] }}" />
                                    <polyline fill="none" stroke="#10b981" stroke-width="2.5" stroke-linejoin="round" points="{{ $this->trafficChart['tx_path'] }}" />
                                </svg>
                                <div class="mt-1 flex justify-between text-[10px] text-gray-500">
                                    <span>{{ $this->trafficChart['points'][0]['label'] ?? '' }}</span>
                                    <span>Skala maks: {{ $this->trafficChart['max_mbps'] }} Mbps</span>
                                    <span>{{ $this->trafficChart['points'][count($this->trafficChart['points']) - 1]['label'] ?? '' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </x-filament::section>

                <x-filament::section>
                    <x-slot name="heading">Status Interface Live ({{ count($this->liveInterfaces) }})</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Interface</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-right">RX Total</th>
                                    <th class="px-3 py-2 text-right">TX Total</th>
                                    <th class="px-3 py-2 text-left">Komentar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                            <h3>PPP Active &amp; Secrets ({{ count($this->livePppRows) }})</h3>
                            <p class="text-xs text-gray-500">Password secret PPPoE tidak pernah dibaca, dikirim, atau ditampilkan.</p>
                        </div>
                        <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari username / nama / IP..." class="w-full max-w-xs" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Profil</th>
                                    <th class="px-3 py-2 text-left">IP</th>
                                    <th class="px-3 py-2 text-left">Uptime</th>
                                    <th class="px-3 py-2 text-left">Terakhir Putus</th>
                                    <th class="px-3 py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($this->livePppRows as $row)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $row['username'] }}</td>
                                        <td class="px-3 py-2 text-xs">
                                            @if ($row['customer_id'])
                                                <a href="/admin/customers/{{ $row['customer_id'] }}" class="font-medium text-primary-600 underline">{{ $row['customer_name'] }}</a>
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
                                        <td class="px-3 py-2 text-right">
                                            @if ($row['online'] && $row['ip'] !== '-')
                                                <button type="button" class="tc-mon-quick-btn" wire:click="quickPing('{{ $row['ip'] }}')">Ping</button>
                                            @else
                                                <span class="text-xs text-gray-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-3 py-4 text-center text-gray-500">Tidak ada data PPP.</td></tr>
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
                        <h3>Simple Queues / Bandwidth ({{ count($this->liveQueues) }})</h3>
                        <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari queue / pelanggan / IP..." class="w-full max-w-xs" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Nama Queue</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">Target</th>
                                    <th class="px-3 py-2 text-left">Rate (Up/Down)</th>
                                    <th class="px-3 py-2 text-left">Max Limit</th>
                                    <th class="px-3 py-2 text-left">Bytes (Up/Down)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">User</th>
                                    <th class="px-3 py-2 text-left">IP</th>
                                    <th class="px-3 py-2 text-left">MAC</th>
                                    <th class="px-3 py-2 text-left">Uptime</th>
                                    <th class="px-3 py-2 text-right">In / Out</th>
                                    <th class="px-3 py-2 text-left">Server</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                        <h3>DHCP Leases ({{ count($this->liveDhcpLeases) }})</h3>
                        <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari IP / hostname / MAC..." class="w-full max-w-xs" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">IP</th>
                                    <th class="px-3 py-2 text-left">MAC</th>
                                    <th class="px-3 py-2 text-left">Hostname</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Tipe</th>
                                    <th class="px-3 py-2 text-left">Komentar</th>
                                    <th class="px-3 py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                                        <td class="px-3 py-2 text-right">
                                            <button type="button" class="tc-mon-quick-btn" wire:click="quickPing('{{ $dl['address'] }}')">Ping</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">Tidak ada DHCP lease.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- TAB: Netwatch AP/ODP --}}
            @if ($activeTab === 'netwatch')
                @php
                    $nwList = $this->liveNetwatch;
                    $nwUp = collect($nwList)->filter(fn ($n) => empty($n['disabled']) && strtolower($n['status']) === 'up')->count();
                    $nwDown = collect($nwList)->filter(fn ($n) => empty($n['disabled']) && strtolower($n['status']) === 'down')->count();
                    $nwOff = collect($nwList)->filter(fn ($n) => ! empty($n['disabled']))->count();
                @endphp
                <x-filament::section>
                    <x-slot name="heading">Netwatch — Status AP / ODP / Perangkat Penting ({{ count($nwList) }})</x-slot>
                    <x-slot name="description">Dicek otomatis tiap 1 menit. Jika ada host DOWN, peringatan dikirim ke WA/Telegram dengan cooldown anti-spam.</x-slot>

                    <div class="tc-mon-stat-strip">
                        <span class="tc-mon-chip">Total Host: <strong>{{ count($nwList) }}</strong></span>
                        <span class="tc-mon-chip" style="color: var(--tc-success-text); background: var(--tc-success-bg); border-color: var(--tc-success-border);">UP: <strong>{{ $nwUp }}</strong></span>
                        <span class="tc-mon-chip" style="color: {{ $nwDown > 0 ? 'var(--tc-danger-text)' : 'var(--tc-text-soft)' }}; {{ $nwDown > 0 ? 'background: var(--tc-danger-bg); border-color: var(--tc-danger-border);' : '' }}">DOWN: <strong>{{ $nwDown }}</strong></span>
                        @if ($nwOff > 0)
                            <span class="tc-mon-chip">Nonaktif: <strong>{{ $nwOff }}</strong></span>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Host</th>
                                    <th class="px-3 py-2 text-left">Nama / Komentar</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Sejak</th>
                                    <th class="px-3 py-2 text-left">Tipe</th>
                                    <th class="px-3 py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($nwList as $nw)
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
                                        <td class="px-3 py-2 text-right">
                                            <button type="button" class="tc-mon-quick-btn" wire:click="quickPing('{{ $nw['host'] }}')">Ping</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Belum ada host Netwatch di router ini.</td></tr>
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
                        <h3>Log Router Terbaru ({{ count($this->liveRouterLogs) }})</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <div style="min-width: 160px;">
                                <select wire:model.live="logTopicFilter">
                                    <option value="all">Semua Topik</option>
                                    <option value="pppoe">PPPoE</option>
                                    <option value="hotspot">Hotspot</option>
                                    <option value="dhcp">DHCP</option>
                                    <option value="system">System</option>
                                    <option value="error">Error</option>
                                    <option value="warning">Warning</option>
                                </select>
                            </div>
                            <input type="search" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari pesan log..." class="w-48" />
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Topik</th>
                                    <th class="px-3 py-2 text-left">Pesan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                            <label for="pingTarget">Target IP / Hostname</label>
                            <input id="pingTarget" type="text" wire:model="pingTarget" placeholder="8.8.8.8" />
                        </div>
                        <div class="w-24">
                            <label for="pingCount">Jumlah</label>
                            <input id="pingCount" type="number" min="1" max="5" wire:model="pingCount" />
                        </div>
                        <x-filament::button type="submit" icon="heroicon-o-signal" wire:loading.attr="disabled">
                            Jalankan Ping
                        </x-filament::button>
                    </form>

                    @if ($pingResult !== null)
                        <div class="mt-4 rounded-lg border p-3 text-sm {{ $pingResult['success'] ? 'border-success-300 bg-success-50 text-success-900' : 'border-danger-300 bg-danger-50 text-danger-800' }}">
                            <strong>{{ $pingResult['message'] }}</strong>
                            @if (! empty($pingResult['data']['avg_rtt']))
                                <div class="mt-1 text-xs">Rata-rata RTT: {{ $pingResult['data']['avg_rtt'] }} · Packet Loss: {{ $pingResult['data']['packet_loss'] }}%</div>
                            @endif
                        </div>

                        @if (! empty($pingResult['data']['replies']))
                            <div class="mt-3 overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50">
                                        <tr><th class="px-3 py-1.5 text-left">Seq</th><th class="px-3 py-1.5 text-left">Host</th><th class="px-3 py-1.5 text-left">Size</th><th class="px-3 py-1.5 text-left">TTL</th><th class="px-3 py-1.5 text-left">Time</th><th class="px-3 py-1.5 text-left">Status</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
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
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Peristiwa</th>
                                    <th class="px-3 py-2 text-left">IP Address</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Jenis</th>
                                    <th class="px-3 py-2 text-left">Pesan</th>
                                    <th class="px-3 py-2 text-left">Kanal</th>
                                    <th class="px-3 py-2 text-left">Terkirim</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Nama File</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-right">Ukuran</th>
                                    <th class="px-3 py-2 text-left">SHA-256</th>
                                    <th class="px-3 py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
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
                                                <a href="{{ route('admin.downloads.router-backup', $backup) }}" class="text-xs font-medium text-primary-600 underline">Unduh (.rsc)</a>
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
