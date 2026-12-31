<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Banner Status --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $record->name }}</span>
                    <x-filament::badge :color="$isSimulated ? 'info' : 'success'">
                        {{ $isSimulated ? 'Mode Simulasi' : 'Router Asli' }}
                    </x-filament::badge>
                    <x-filament::badge :color="$record->read_only ? 'warning' : 'danger'">
                        {{ $record->read_only ? 'Baca Saja (Aman)' : 'Baca + Tulis' }}
                    </x-filament::badge>
                </div>
                <div class="text-xs text-gray-500">
                    API: <code>{{ ($record->use_ssl ? 'ssl://' : '').$record->host.':'.$record->port }}</code> ·
                    User: <code>{{ $record->username }}</code> ·
                    Prefix kelola: <code>{{ $record->managed_comment_prefix }}</code>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                <x-filament::button
                    type="button"
                    size="sm"
                    color="gray"
                    icon="heroicon-o-clipboard-document"
                    x-on:click="navigator.clipboard.writeText('{{ $record->winbox_address }}'); copied = true; setTimeout(() => copied = false, 2000)"
                >
                    <span x-show="!copied">Salin Alamat Winbox ({{ $record->winbox_address }})</span>
                    <span x-show="copied" x-cloak>Alamat Winbox Disalin!</span>
                </x-filament::button>
            </div>
        </div>

        @if ($lastError)
            <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-800 dark:bg-danger-950/40 dark:text-danger-200">
                <strong>Gagal membaca router:</strong> {{ $lastError }}
            </div>
        @endif

        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach ([
                'summary' => 'Ringkasan & Panduan Winbox',
                'interfaces' => 'Interface ('.count($interfaces).')',
                'profiles' => 'Profil PPPoE ('.count($profiles).')',
                'secrets' => 'PPPoE Secret ('.count($secrets).')',
                'sessions' => 'Sesi Aktif ('.count($sessions).')',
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

        {{-- Ringkasan & Skrip Winbox --}}
        @if ($activeTab === 'summary')
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Board / Arsitektur</div>
                    <div class="mt-1 font-semibold">{{ $systemInfo['board_name'] ?? $record->last_board_name ?? '-' }}</div>
                    <div class="text-xs text-gray-500">{{ $systemInfo['architecture'] ?? $record->last_architecture ?? '-' }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Versi RouterOS</div>
                    <div class="mt-1 font-semibold">{{ $systemInfo['version'] ?? $record->last_routeros_version ?? '-' }}</div>
                    <div class="text-xs text-gray-500">Identity: {{ $systemInfo['identity'] ?? $record->last_identity ?? '-' }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Uptime &amp; CPU</div>
                    <div class="mt-1 font-semibold">{{ $systemInfo['uptime'] ?? $record->last_uptime ?? '-' }}</div>
                    <div class="text-xs text-gray-500">CPU Load: {{ isset($systemInfo['cpu_load']) ? $systemInfo['cpu_load'].'%' : ($record->last_cpu_load !== null ? $record->last_cpu_load.'%' : '-') }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Penggunaan Memori</div>
                    @php
                        $totalMem = (int) ($systemInfo['total_memory'] ?? $record->last_total_memory ?? 0);
                        $freeMem = (int) ($systemInfo['free_memory'] ?? $record->last_free_memory ?? 0);
                        $memText = $totalMem > 0
                            ? round(($totalMem - $freeMem) / 1048576, 1).' / '.round($totalMem / 1048576, 1).' MB ('.round((($totalMem - $freeMem) / $totalMem) * 100).'%)'
                            : '-';
                    @endphp
                    <div class="mt-1 font-semibold">{{ $memText }}</div>
                    <div class="text-xs text-gray-500">Sesi aktif: {{ count($sessions) }}</div>
                </div>
            </div>

            <x-filament::section>
                <x-slot name="heading">Skrip Terminal Winbox (RouterOS v7.20.7 · RB5009UG+S+ · Baca Saja)</x-slot>
                <x-slot name="description">
                    Tempel di <strong>Winbox → New Terminal</strong>. Skrip membuat backup dulu, sertifikat API-SSL, user baca saja minimal, dan pembatasan IP WireGuard.
                </x-slot>
                <div x-data="{ copied: false }" class="space-y-3">
                    <div class="flex justify-end">
                        <x-filament::button
                            type="button"
                            size="xs"
                            color="gray"
                            icon="heroicon-o-clipboard-document"
                            x-on:click="navigator.clipboard.writeText($refs.script.innerText); copied = true; setTimeout(() => copied = false, 2000)"
                        >
                            <span x-show="!copied">Salin Skrip Winbox</span>
                            <span x-show="copied" x-cloak>Tersalin!</span>
                        </x-filament::button>
                    </div>
                    <pre x-ref="script" class="overflow-x-auto rounded-lg bg-gray-900 p-4 text-xs leading-relaxed text-gray-100">{{ $this->winboxScript }}</pre>
                </div>
            </x-filament::section>
        @endif

        {{-- Interface --}}
        @if ($activeTab === 'interfaces')
            <x-filament::section>
                <x-slot name="heading">Daftar Interface</x-slot>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left">Nama</th>
                                <th class="px-3 py-2 text-left">Tipe</th>
                                <th class="px-3 py-2 text-left">Status</th>
                                <th class="px-3 py-2 text-right">RX</th>
                                <th class="px-3 py-2 text-right">TX</th>
                                <th class="px-3 py-2 text-left">Komentar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($interfaces as $iface)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $iface['name'] }}</td>
                                    <td class="px-3 py-2">{{ $iface['type'] }}</td>
                                    <td class="px-3 py-2">
                                        @if ($iface['disabled'])
                                            <x-filament::badge color="gray">Nonaktif</x-filament::badge>
                                        @elseif ($iface['running'])
                                            <x-filament::badge color="success">Aktif</x-filament::badge>
                                        @else
                                            <x-filament::badge color="warning">Down</x-filament::badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right">{{ $this->formatBytes($iface['rx_byte'] ?? 0) }}</td>
                                    <td class="px-3 py-2 text-right">{{ $this->formatBytes($iface['tx_byte'] ?? 0) }}</td>
                                    <td class="px-3 py-2 text-gray-500">{{ $iface['comment'] ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada data interface.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Profil PPPoE --}}
        @if ($activeTab === 'profiles')
            <x-filament::section>
                <x-slot name="heading">Profil PPPoE</x-slot>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left">Nama Profil</th>
                                <th class="px-3 py-2 text-left">Local Address</th>
                                <th class="px-3 py-2 text-left">Remote Pool</th>
                                <th class="px-3 py-2 text-left">Rate Limit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($profiles as $profile)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $profile['name'] }}</td>
                                    <td class="px-3 py-2">{{ $profile['local_address'] }}</td>
                                    <td class="px-3 py-2">{{ $profile['remote_address'] }}</td>
                                    <td class="px-3 py-2">{{ $profile['rate_limit'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Tidak ada data profil PPPoE.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- PPPoE Secret --}}
        @if ($activeTab === 'secrets')
            <x-filament::section>
                <x-slot name="heading">PPPoE Secret di Router</x-slot>
                <x-slot name="description">Secret tanpa penanda/data di web ditandai sebagai <em>Di luar TantriCell</em> dan tidak akan diubah otomatis.</x-slot>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left">Username</th>
                                <th class="px-3 py-2 text-left">Profil</th>
                                <th class="px-3 py-2 text-left">Status</th>
                                <th class="px-3 py-2 text-left">Pengelolaan</th>
                                <th class="px-3 py-2 text-left">Komentar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($secrets as $secret)
                                @php
                                    $prefix = $record->managed_comment_prefix ?: 'TantriCell';
                                    $isManaged = isset($managedUsernames[$secret['name']]) || str_starts_with((string) $secret['comment'], $prefix);
                                @endphp
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs font-medium">{{ $secret['name'] }}</td>
                                    <td class="px-3 py-2">{{ $secret['profile'] }}</td>
                                    <td class="px-3 py-2">
                                        <x-filament::badge :color="$secret['disabled'] ? 'danger' : 'success'">
                                            {{ $secret['disabled'] ? 'Nonaktif' : 'Aktif' }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-2">
                                        <x-filament::badge :color="$isManaged ? 'info' : 'gray'">
                                            {{ $isManaged ? 'Terkait Web' : 'Manual Winbox' }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-2 text-gray-500">{{ $secret['comment'] ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Tidak ada PPPoE secret.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Sesi Aktif --}}
        @if ($activeTab === 'sessions')
            <x-filament::section>
                <x-slot name="heading">Sesi Aktif PPPoE</x-slot>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left">Username</th>
                                <th class="px-3 py-2 text-left">IP Address</th>
                                <th class="px-3 py-2 text-left">Uptime</th>
                                <th class="px-3 py-2 text-left">Caller ID (MAC)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($sessions as $session)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs font-medium">{{ $session['name'] }}</td>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $session['address'] }}</td>
                                    <td class="px-3 py-2">{{ $session['uptime'] }}</td>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $session['caller_id'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Tidak ada sesi aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
