<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Pemilih Router & Status Keamanan --}}
        <x-filament::section>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="w-full max-w-sm space-y-1">
                    <label for="routerSelect" class="text-sm font-medium text-gray-700 dark:text-gray-200">
                        Pilih Router MikroTik
                    </label>
                    <select
                        id="routerSelect"
                        wire:model.live="routerId"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                    >
                        <option value="">-- Pilih router --</option>
                        @foreach ($this->routers as $router)
                            <option value="{{ $router->id }}">
                                {{ $router->name }} ({{ $router->host }}){{ $router->read_only ? ' · Baca Saja' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge :color="$this->isSimulationMode ? 'info' : 'success'">
                        {{ $this->isSimulationMode ? 'Mode Simulasi Aktif' : 'Router Asli' }}
                    </x-filament::badge>
                    @if ($this->currentRouter)
                        <x-filament::badge :color="$this->currentRouter->read_only ? 'warning' : 'danger'">
                            {{ $this->currentRouter->read_only ? 'Baca Saja (Aman)' : 'Baca + Tulis' }}
                        </x-filament::badge>
                    @endif
                    <x-filament::button
                        tag="a"
                        color="gray"
                        icon="heroicon-o-link"
                        :href="\App\Filament\Pages\MatchSecretsPage::getUrl($this->currentRouter ? ['router' => $this->currentRouter->id] : [])"
                    >
                        Cocokkan Secret
                    </x-filament::button>
                    <x-filament::button
                        type="button"
                        icon="heroicon-o-arrow-path"
                        wire:click="compare"
                        wire:loading.attr="disabled"
                        :disabled="! $this->currentRouter"
                    >
                        Bandingkan Data Web vs Router
                    </x-filament::button>
                </div>
            </div>

            @if ($this->currentRouter && $this->currentRouter->read_only && ! $this->isSimulationMode)
                <div class="mt-4 rounded-lg border border-warning-300 bg-warning-50 p-3 text-sm text-warning-800 dark:border-warning-700 dark:bg-warning-950/40 dark:text-warning-200">
                    Router <strong>{{ $this->currentRouter->name }}</strong> sedang dalam mode <strong>Baca Saja</strong>. Impor ke web dan laporan selisih tetap bisa dijalankan, tetapi perintah ubah ke router akan ditolak.
                </div>
            @endif
        </x-filament::section>

        @if ($diffResult === null)
            <x-filament::section>
                <div class="py-8 text-center text-sm text-gray-500">
                    Klik <strong>Bandingkan Data Web vs Router</strong> untuk memeriksa selisih PPPoE secret, mendeteksi perubahan dari Winbox, dan menyiapkan impor pelanggan dengan pratinjau.
                </div>
            </x-filament::section>
        @elseif (! $diffResult['success'])
            <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-800 dark:bg-danger-950/40 dark:text-danger-200">
                <strong>Gagal membaca router:</strong> {{ $diffResult['message'] }}
            </div>
        @else
            {{-- Ringkasan Selisih --}}
            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Cocok</div>
                    <div class="mt-1 text-2xl font-bold text-success-600">{{ $diffResult['matched_count'] }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Hanya di Router</div>
                    <div class="mt-1 text-2xl font-bold text-info-600">{{ count($diffResult['only_in_router']) }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Hanya di Web</div>
                    <div class="mt-1 text-2xl font-bold text-warning-600">{{ count($diffResult['only_in_web']) }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Beda Profil (Winbox)</div>
                    <div class="mt-1 text-2xl font-bold text-danger-600">{{ count($diffResult['profile_mismatches']) }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Beda Status</div>
                    <div class="mt-1 text-2xl font-bold text-danger-600">{{ count($diffResult['status_mismatches']) }}</div>
                </div>
            </div>

            {{-- Panel Konfirmasi Pratinjau Aksi Massal --}}
            @if ($pendingPreview !== null)
                <div class="rounded-xl border-2 border-primary-500 bg-primary-50 p-4 dark:bg-primary-950/30">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1 text-sm">
                            @if ($pendingPreview === 'import')
                                <div class="font-bold text-primary-900 dark:text-primary-100">
                                    Pratinjau Impor {{ count($selectedSecrets) }} PPPoE Secret ke Web
                                </div>
                                <div class="text-primary-800 dark:text-primary-200">
                                    Jatuh tempo default: tanggal <strong>{{ $defaultDueDay }}</strong>. Secret akan dibuat sebagai pelanggan aktif dengan catatan melengkapi nomor WA &amp; alamat.
                                </div>
                            @elseif ($pendingPreview === 'create')
                                <div class="font-bold text-primary-900 dark:text-primary-100">
                                    Pratinjau Buat {{ count($selectedCreateIds) }} Secret di Router
                                </div>
                                <div class="text-primary-800 dark:text-primary-200">
                                    Perintah masuk antrean dengan penanda kepemilikan <code>{{ $this->currentRouter?->managed_comment_prefix ?? 'TantriCell' }}</code>.
                                </div>
                            @elseif ($pendingPreview === 'update_profile')
                                <div class="font-bold text-primary-900 dark:text-primary-100">
                                    Pratinjau Sinkronisasi Profil ({{ count($selectedProfileIds) }} pelanggan)
                                </div>
                                <div class="text-primary-800 dark:text-primary-200">
                                    Profil PPPoE pada secret berpenanda TantriCell akan disamakan dengan paket/status isolir di web. Sesi aktif diputus sesaat agar profil baru aktif.
                                </div>
                            @elseif ($pendingPreview === 'status')
                                <div class="font-bold text-primary-900 dark:text-primary-100">
                                    Pratinjau Sinkronisasi Status ({{ count($selectedStatusIds) }} pelanggan)
                                </div>
                                <div class="text-primary-800 dark:text-primary-200">
                                    Pelanggan berhenti hanya <strong>dinonaktifkan</strong> di router, tidak pernah dihapus.
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <x-filament::button size="sm" color="gray" wire:click="cancelPreview">Batal</x-filament::button>
                            @if ($pendingPreview === 'import')
                                <x-filament::button size="sm" color="primary" wire:click="confirmImport">Konfirmasi &amp; Impor</x-filament::button>
                            @elseif ($pendingPreview === 'create')
                                <x-filament::button size="sm" color="warning" wire:click="confirmDispatchCreate">Konfirmasi &amp; Antrekan</x-filament::button>
                            @elseif ($pendingPreview === 'update_profile')
                                <x-filament::button size="sm" color="danger" wire:click="confirmDispatchProfiles">Konfirmasi &amp; Antrekan</x-filament::button>
                            @elseif ($pendingPreview === 'status')
                                <x-filament::button size="sm" color="danger" wire:click="confirmDispatchStatuses">Konfirmasi &amp; Antrekan</x-filament::button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tabs --}}
            <div class="flex flex-wrap gap-2">
                @foreach ([
                    'only_in_router' => 'Hanya di Router ('.count($diffResult['only_in_router']).')',
                    'only_in_web' => 'Hanya di Web ('.count($diffResult['only_in_web']).')',
                    'profile_mismatches' => 'Beda Profil ('.count($diffResult['profile_mismatches']).')',
                    'status_mismatches' => 'Beda Status ('.count($diffResult['status_mismatches']).')',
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

            {{-- Tab 1: Hanya di Router (Impor) --}}
            @if ($activeTab === 'only_in_router')
                <x-filament::section>
                    <x-slot name="heading">PPPoE Secret di Router Belum Ada di Web</x-slot>
                    <x-slot name="description">Pilih secret untuk diimpor sebagai pelanggan. Paket otomatis dicocokkan berdasarkan nama profil PPPoE.</x-slot>

                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div class="flex flex-wrap items-end gap-3">
                            <div>
                                <label for="defaultDueDay" class="block text-xs text-gray-500">Jatuh Tempo Default</label>
                                <input
                                    id="defaultDueDay"
                                    type="number"
                                    min="1"
                                    max="31"
                                    wire:model="defaultDueDay"
                                    class="mt-1 w-24 rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800"
                                />
                            </div>
                            <x-filament::button size="sm" color="gray" wire:click="selectAllSecrets">Pilih Semua</x-filament::button>
                        </div>
                        <x-filament::button size="sm" color="primary" wire:click="openPreview('import')">
                            Pratinjau &amp; Impor ({{ count($selectedSecrets) }})
                        </x-filament::button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="w-10 px-3 py-2"></th>
                                    <th class="px-3 py-2 text-left">Username PPPoE</th>
                                    <th class="px-3 py-2 text-left">Profil Router</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-left">Paket Tujuan</th>
                                    <th class="px-3 py-2 text-left">Komentar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($diffResult['only_in_router'] as $secret)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <input type="checkbox" value="{{ $secret['name'] }}" wire:model.live="selectedSecrets" class="rounded border-gray-300" />
                                        </td>
                                        <td class="px-3 py-2 font-mono text-xs font-medium">{{ $secret['name'] }}</td>
                                        <td class="px-3 py-2">{{ $secret['profile'] }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$secret['disabled'] ? 'danger' : 'success'">
                                                {{ $secret['disabled'] ? 'Nonaktif' : 'Aktif' }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2">
                                            <select
                                                wire:model="packageOverrides.{{ $secret['name'] }}"
                                                class="rounded-lg border border-gray-300 px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-800"
                                            >
                                                <option value="">-- Paket default aktif --</option>
                                                @foreach ($this->packages as $pkg)
                                                    <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->pppoe_profile ?: 'tanpa profil' }})</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2 text-gray-500">{{ $secret['comment'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Semua secret di router sudah terdaftar di web.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- Tab 2: Hanya di Web --}}
            @if ($activeTab === 'only_in_web')
                <x-filament::section>
                    <x-slot name="heading">Pelanggan Web Belum Memiliki Secret di Router</x-slot>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <x-filament::button size="sm" color="gray" wire:click="selectAllCreate">Pilih Semua</x-filament::button>
                        <x-filament::button size="sm" color="warning" wire:click="openPreview('create')">
                            Pratinjau &amp; Buat Secret ({{ count($selectedCreateIds) }})
                        </x-filament::button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="w-10 px-3 py-2"></th>
                                    <th class="px-3 py-2 text-left">Kode</th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">Username PPPoE</th>
                                    <th class="px-3 py-2 text-left">Profil Target</th>
                                    <th class="px-3 py-2 text-left">Status Web</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($diffResult['only_in_web'] as $row)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <input type="checkbox" value="{{ $row['customer_id'] }}" wire:model.live="selectedCreateIds" class="rounded border-gray-300" />
                                        </td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $row['code'] }}</td>
                                        <td class="px-3 py-2 font-medium">{{ $row['name'] }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $row['pppoe_username'] }}</td>
                                        <td class="px-3 py-2">{{ $row['expected_profile'] }}</td>
                                        <td class="px-3 py-2">{{ $row['status'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Semua pelanggan ber-PPPoE sudah ada di router.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- Tab 3: Beda Profil (Deteksi Perubahan Winbox) --}}
            @if ($activeTab === 'profile_mismatches')
                <x-filament::section>
                    <x-slot name="heading">Perbedaan Profil PPPoE (Termasuk Perubahan Manual di Winbox)</x-slot>
                    <x-slot name="description">Secret tanpa penanda kepemilikan aplikasi (<em>Manual Winbox</em>) dikunci agar tidak tertimpa otomatis.</x-slot>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <x-filament::button size="sm" color="gray" wire:click="selectAllManagedProfiles">Pilih Semua yang Terkait Web</x-filament::button>
                        <x-filament::button size="sm" color="danger" wire:click="openPreview('update_profile')">
                            Pratinjau &amp; Samakan Profil ({{ count($selectedProfileIds) }})
                        </x-filament::button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="w-10 px-3 py-2"></th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Profil Web</th>
                                    <th class="px-3 py-2 text-left">Profil Router</th>
                                    <th class="px-3 py-2 text-left">Kepemilikan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($diffResult['profile_mismatches'] as $row)
                                    <tr>
                                        <td class="px-3 py-2">
                                            @if ($row['is_managed'])
                                                <input type="checkbox" value="{{ $row['customer_id'] }}" wire:model.live="selectedProfileIds" class="rounded border-gray-300" />
                                            @else
                                                <span class="text-xs text-gray-400" title="Tidak memiliki penanda aplikasi">Manual</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 font-medium">{{ $row['name'] }} <span class="text-xs text-gray-500">({{ $row['code'] }})</span></td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $row['pppoe_username'] }}</td>
                                        <td class="px-3 py-2 font-medium text-primary-600">{{ $row['expected_profile'] }}</td>
                                        <td class="px-3 py-2 text-danger-600">{{ $row['actual_profile'] }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$row['is_managed'] ? 'info' : 'gray'">
                                                {{ $row['is_managed'] ? 'Terkait Web' : 'Manual Winbox' }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada perbedaan profil PPPoE.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            {{-- Tab 4: Beda Status --}}
            @if ($activeTab === 'status_mismatches')
                <x-filament::section>
                    <x-slot name="heading">Perbedaan Status Aktif / Berhenti</x-slot>
                    <x-slot name="description">Pelanggan berhenti hanya dinonaktifkan di router dan tidak pernah dihapus. Secret manual Winbox dikunci.</x-slot>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <x-filament::button size="sm" color="gray" wire:click="selectAllManagedStatuses">Pilih Semua yang Terkait Web</x-filament::button>
                        <x-filament::button size="sm" color="danger" wire:click="openPreview('status')">
                            Pratinjau &amp; Samakan Status ({{ count($selectedStatusIds) }})
                        </x-filament::button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                                <tr>
                                    <th class="w-10 px-3 py-2"></th>
                                    <th class="px-3 py-2 text-left">Pelanggan</th>
                                    <th class="px-3 py-2 text-left">PPPoE</th>
                                    <th class="px-3 py-2 text-left">Status Web</th>
                                    <th class="px-3 py-2 text-left">Status Router</th>
                                    <th class="px-3 py-2 text-left">Kepemilikan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($diffResult['status_mismatches'] as $row)
                                    <tr>
                                        <td class="px-3 py-2">
                                            @if ($row['is_managed'])
                                                <input type="checkbox" value="{{ $row['customer_id'] }}" wire:model.live="selectedStatusIds" class="rounded border-gray-300" />
                                            @else
                                                <span class="text-xs text-gray-400" title="Tidak memiliki penanda aplikasi">Manual</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 font-medium">{{ $row['name'] }} <span class="text-xs text-gray-500">({{ $row['code'] }})</span></td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $row['pppoe_username'] }}</td>
                                        <td class="px-3 py-2 font-medium">{{ $row['expected_state'] }}</td>
                                        <td class="px-3 py-2 text-danger-600">{{ $row['actual_state'] }}</td>
                                        <td class="px-3 py-2">
                                            <x-filament::badge :color="$row['is_managed'] ? 'info' : 'gray'">
                                                {{ $row['is_managed'] ? 'Terkait Web' : 'Manual Winbox' }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Tidak ada perbedaan status aktif/berhenti.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
