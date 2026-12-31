<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Pemilih Router & Aksi Cepat --}}
        <x-filament::section>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="w-full max-w-sm space-y-1">
                    <label for="monitorRouterSelect" class="text-sm font-medium text-gray-700 dark:text-gray-200">
                        Pilih Router MikroTik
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

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge :color="$this->isSimulationMode ? 'info' : 'success'">
                        {{ $this->isSimulationMode ? 'Mode Simulasi' : 'Router Asli' }}
                    </x-filament::badge>
                    <x-filament::button
                        type="button"
                        size="sm"
                        icon="heroicon-o-arrow-path"
                        wire:click="pollNow"
                        wire:loading.attr="disabled"
                        :disabled="! $this->currentRouter"
                    >
                        Ambil Data Sekarang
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
                        Backup Terenkripsi
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        @if ($this->currentRouter)
            {{-- KPI Cards --}}
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Status Router</div>
                    <div class="mt-1 flex items-center gap-2">
                        <x-filament::badge :color="match($this->currentRouter->last_status) { 'online' => 'success', 'simulated' => 'info', 'offline' => 'danger', default => 'gray' }">
                            {{ $this->currentRouter->formatted_status }}
                        </x-filament::badge>
                    </div>
                    <div class="mt-1 text-xs text-gray-500">
                        Dicek: {{ $this->currentRouter->last_checked_at?->diffForHumans() ?? 'Belum pernah' }}
                    </div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Pelanggan Online</div>
                    <div class="mt-1 text-2xl font-bold text-success-600">{{ $this->summary['online'] }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Pelanggan Offline</div>
                    <div class="mt-1 text-2xl font-bold text-gray-600 dark:text-gray-300">{{ $this->summary['offline'] }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Putus Sesi Hari Ini</div>
                    <div class="mt-1 text-2xl font-bold text-danger-600">{{ $this->summary['disconnects_today'] }}</div>
                </div>
            </div>

            {{-- Grafik Trafik Interface --}}
            <x-filament::section>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold">Grafik Trafik Interface (24 Sampel Terakhir)</h3>
                        <p class="text-xs text-gray-500">Dihitung dari selisih counter RX/TX antar siklus polling (otomatis setiap 5 menit).</p>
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
                    <div class="py-8 text-center text-sm text-gray-500">
                        Belum ada sampel trafik. Klik <strong>Ambil Data Sekarang</strong> minimal 2 kali untuk melihat laju RX/TX (Mbps).
                    </div>
                @else
                    <div class="mt-4 space-y-2">
                        <div class="flex flex-wrap items-center gap-4 text-xs text-gray-600 dark:text-gray-300">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-sky-500"></span> RX (Download)
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span> TX (Upload)
                            </span>
                            <span class="text-gray-400">Skala maks: {{ $this->trafficChart['max_mbps'] }} Mbps</span>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/60">
                            <svg viewBox="0 0 720 180" class="h-44 w-full min-w-[480px]" role="img" aria-label="Grafik Trafik Interface">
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

            {{-- Tabs --}}
            <div class="flex flex-wrap gap-2">
                @foreach ([
                    'customers' => 'Status & Pemakaian Pelanggan ('.$this->customers->count().')',
                    'events' => 'Riwayat Putus Sesi ('.$this->sessionEvents->count().')',
                    'alerts' => 'Peringatan ('.$this->alerts->count().')',
                    'backups' => 'Backup Terenkripsi ('.$this->backups->count().')',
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

            {{-- Tab 1: Pelanggan --}}
            @if ($activeTab === 'customers')
                <x-filament::section>
                    <x-slot name="heading">Status Online/Offline &amp; Pemakaian 30 Hari</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">IP / MAC</th>
                                    <th class="px-3 py-2 text-left">Terakhir Online</th>
                                    <th class="px-3 py-2 text-right">RX (30h)</th>
                                    <th class="px-3 py-2 text-right">TX (30h)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->customers as $cust)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $cust->name }} <span class="text-xs text-gray-500">({{ $cust->code }})</span></td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $cust->pppoe_username }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$cust->is_online ? 'success' : 'gray'">
                                                {{ $cust->is_online ? 'Online' : 'Offline' }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 font-mono text-xs">
                                            <div>{{ $cust->last_ip_address ?: '-' }}</div>
                                            <div class="text-gray-400">{{ $cust->last_caller_id ?: '' }}</div>
                                        </td>
                                        <td class="px-3 py-2 text-xs text-gray-500">{{ $cust->last_seen_at?->format('d M Y H:i') ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right">{{ $this->formatBytes($cust->usage_rx_bytes) }}</td>
                                        <td class="px-3 py-2 text-right">{{ $this->formatBytes($cust->usage_tx_bytes) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">Belum ada pelanggan ber-PPPoE pada router ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- Tab 2: Riwayat Putus Sesi --}}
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

            {{-- Tab 3: Peringatan --}}
            @if ($activeTab === 'alerts')
                <x-filament::section>
                    <x-slot name="heading">Peringatan Otomatis (dengan Cooldown Anti-Spam)</x-slot>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Waktu</th>
                                    <th class="px-3 py-2 text-left">Jenis</th>
                                    <th class="px-3 py-2 text-left">Pesan</th>
                                    <th class="px-3 py-2 text-left">Terkirim WA</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->alerts as $alert)
                                    <tr>
                                        <td class="px-3 py-2 text-xs">{{ $alert->created_at?->format('d M Y H:i') }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="match($alert->severity) { 'critical' => 'danger', 'warning' => 'warning', default => 'info' }">
                                                {{ match($alert->type) { 'router_offline' => 'Router Offline', 'mass_disconnect' => 'Putus Massal', 'router_recovered' => 'Router Pulih', default => $alert->type } }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 whitespace-pre-line text-xs">{{ $alert->message }}</td>
                                        <td class="px-3 py-2 text-xs">{{ $alert->notified ? 'Ya' : 'Tidak' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Belum ada peringatan tercatat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- Tab 4: Backup Terenkripsi --}}
            @if ($activeTab === 'backups')
                <x-filament::section>
                    <x-slot name="heading">Riwayat Backup Konfigurasi Router (Privat &amp; Terenkripsi)</x-slot>
                    <x-slot name="description">File disimpan terenkripsi di <code>storage/app/private/router-backups</code> dan hanya dapat diunduh oleh Owner.</x-slot>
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
                                                <a href="{{ route('admin.downloads.router-backup', $backup) }}" class="text-xs font-medium text-primary-600 hover:underline">
                                                    Unduh (.rsc)
                                                </a>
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
