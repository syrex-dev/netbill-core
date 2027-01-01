<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header Pemilih Router & Keamanan --}}
        <x-filament::section>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="w-full max-w-sm space-y-1">
                    <label for="matchRouterSelect" class="text-sm font-medium text-gray-700 dark:text-gray-200">
                        Pilih Router MikroTik
                    </label>
                    <select
                        id="matchRouterSelect"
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
                        {{ $this->isSimulationMode ? 'Mode Simulasi' : 'Router Asli' }}
                    </x-filament::badge>
                    @if ($this->currentRouter)
                        <x-filament::badge :color="$this->currentRouter->read_only ? 'warning' : 'danger'">
                            {{ $this->currentRouter->read_only ? 'Baca Saja (Aman)' : 'Baca + Tulis' }}
                        </x-filament::badge>
                    @endif
                    <x-filament::button
                        type="button"
                        icon="heroicon-o-arrow-path"
                        wire:click="loadOverview"
                        wire:loading.attr="disabled"
                        :disabled="! $this->currentRouter"
                    >
                        Muat Ulang Daftar
                    </x-filament::button>
                </div>
            </div>

            <div class="mt-4 rounded-lg border border-info-200 bg-info-50 p-3 text-sm text-info-900 dark:border-info-800 dark:bg-info-950/30 dark:text-info-200">
                <strong>Mode Aman (Hanya Web):</strong> Menghubungkan secret hanya menyimpan data di web dan <strong>tidak mengubah router MikroTik</strong>. Password secret <strong>tidak pernah dibaca atau disimpan</strong>. Tidak ada pencocokan otomatis — semua pasangan wajib Anda konfirmasi.
            </div>
        </x-filament::section>

        @if (! $this->currentRouter)
            <x-filament::section>
                <div class="py-8 text-center text-sm text-gray-500">
                    Pilih router MikroTik terlebih dahulu untuk mencocokkan PPPoE secret dengan pelanggan.
                </div>
            </x-filament::section>
        @elseif ($overview === null)
            <x-filament::section>
                <div class="py-8 text-center text-sm text-gray-500">
                    Memuat daftar secret dan pelanggan...
                </div>
            </x-filament::section>
        @elseif (! $overview['success'])
            <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-800 dark:bg-danger-950/40 dark:text-danger-200">
                <strong>Gagal membaca router:</strong> {{ $overview['message'] }}
            </div>
        @else
            {{-- KPI Ringkas --}}
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Sudah Terhubung</div>
                    <div class="mt-1 text-2xl font-bold text-success-600">{{ $overview['linked_count'] }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Secret Belum Terhubung</div>
                    <div class="mt-1 text-2xl font-bold text-info-600">{{ count($overview['unlinked_secrets']) }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Pelanggan Tanpa Secret</div>
                    <div class="mt-1 text-2xl font-bold text-warning-600">{{ count($overview['unlinked_customers']) }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs text-gray-500">Secret Punya Saran</div>
                    <div class="mt-1 text-2xl font-bold text-primary-600">{{ $this->suggestionCount }}</div>
                </div>
            </div>

            {{-- Konfirmasi Manual Hubungkan Secret --}}
            @if ($pendingLink !== null)
                <div
                    wire:key="pending-link-{{ $pendingLink['customer_id'] }}-{{ md5($pendingLink['secret_name']) }}"
                    x-data
                    x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                    class="rounded-xl border-2 border-primary-500 bg-primary-50 p-4 dark:bg-primary-950/30"
                >
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1 text-sm">
                            <div class="font-bold text-primary-900 dark:text-primary-100">
                                Konfirmasi Hubungkan Secret (Hanya Data Web)
                            </div>
                            <div class="text-primary-800 dark:text-primary-200">
                                Pelanggan: <strong>{{ $pendingLink['customer_name'] }}</strong> ({{ $pendingLink['customer_code'] }})
                                &rarr; Secret: <strong>{{ $pendingLink['secret_name'] }}</strong>
                                · Profil: <code>{{ $pendingLink['secret_profile'] }}</code>
                                · Status: <strong>{{ $pendingLink['is_online'] ? 'Online' : 'Offline' }}</strong>
                                @if ($pendingLink['last_logged_out'] !== '')
                                    · Terakhir putus: {{ $pendingLink['last_logged_out'] }}
                                @endif
                            </div>
                            @if (! $pendingLink['is_managed'])
                                <div class="text-xs font-medium text-warning-700 dark:text-warning-300">
                                    Catatan: Secret ini tidak memiliki penanda TantriCell (kemungkinan buatan Winbox). Menghubungkan tetap aman (tidak mengubah router). Saat isolir manual nanti, sistem akan meminta konfirmasi ulang beserta nama pelanggan dan nama secret.
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::button type="button" color="gray" wire:click="cancelPendingLink">
                                Batal
                            </x-filament::button>
                            <x-filament::button type="button" color="primary" icon="heroicon-o-check" wire:click="confirmLink">
                                Ya, Hubungkan Sekarang
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Modal/Panel Inline: Jadikan Secret sebagai Pelanggan Baru --}}
            @if ($newCustomerForm !== null)
                <div
                    wire:key="new-cust-{{ md5($newCustomerForm['username']) }}"
                    x-data
                    x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                >
                <x-filament::section>
                    <x-slot name="heading">
                        Jadikan Secret '{{ $newCustomerForm['username'] }}' Pelanggan Baru
                    </x-slot>
                    <x-slot name="description">
                        Menggunakan ulang alur impor Fase 10. Router tidak diubah.
                    </x-slot>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Nama Pelanggan</label>
                            <input type="text" wire:model="newCustomerForm.name" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Nomor WhatsApp</label>
                            <input type="text" wire:model="newCustomerForm.phone" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Paket Internet</label>
                            <select wire:model="newCustomerForm.package_id" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                                @foreach ($this->packages as $pkg)
                                    <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps · {{ $pkg->pppoe_profile }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Tanggal Jatuh Tempo (1–31)</label>
                            <input type="number" min="1" max="31" wire:model="newCustomerForm.due_day" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" />
                        </div>
                        <div class="space-y-1 md:col-span-2">
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Alamat Pemasangan</label>
                            <input type="text" wire:model="newCustomerForm.address" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" />
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        <x-filament::button type="button" color="gray" wire:click="cancelNewCustomerModal">
                            Batal
                        </x-filament::button>
                        <x-filament::button type="button" color="success" icon="heroicon-o-user-plus" wire:click="confirmCreateCustomerFromSecret">
                            Buat Pelanggan Baru
                        </x-filament::button>
                    </div>
                </x-filament::section>
                </div>
            @endif

            {{-- Tab Switcher --}}
            <div class="flex flex-wrap gap-2">
                <x-filament::button
                    type="button"
                    size="sm"
                    :color="$activeTab === 'secrets' ? 'primary' : 'gray'"
                    wire:click="$set('activeTab', 'secrets')"
                >
                    Secret Belum Terhubung ({{ count($overview['unlinked_secrets']) }})
                </x-filament::button>
                <x-filament::button
                    type="button"
                    size="sm"
                    :color="$activeTab === 'customers' ? 'primary' : 'gray'"
                    wire:click="$set('activeTab', 'customers')"
                >
                    Pelanggan Tanpa Secret ({{ count($overview['unlinked_customers']) }})
                </x-filament::button>
            </div>

            {{-- TAB 1: Secret Belum Terhubung --}}
            @if ($activeTab === 'secrets')
                <x-filament::section>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                            Daftar Secret Belum Terhubung di {{ $this->currentRouter->name }}
                        </div>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="searchSecret"
                            placeholder="Cari nama secret, profil, komentar..."
                            class="w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                        />
                    </div>

                    @if (empty($this->filteredSecrets))
                        <div class="py-8 text-center text-sm text-gray-500">
                            Tidak ada secret yang belum terhubung pada router ini.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                                        <th class="px-3 py-2">Secret &amp; Info</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Saran Kecocokan (Konfirmasi Manual)</th>
                                        <th class="px-3 py-2">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach ($this->filteredSecrets as $secret)
                                        <tr wire:key="sec-row-{{ md5($secret['name']) }}" class="align-top">
                                            <td class="px-3 py-3">
                                                <div class="font-semibold text-gray-900 dark:text-white">{{ $secret['name'] }}</div>
                                                <div class="mt-0.5 text-xs text-gray-500">
                                                    Profil: <code>{{ $secret['profile'] }}</code>
                                                    @if (! $secret['is_managed'])
                                                        <span class="ml-1 rounded bg-warning-100 px-1.5 py-0.5 text-warning-800 dark:bg-warning-900/40 dark:text-warning-200">Manual Winbox</span>
                                                    @else
                                                        <span class="ml-1 rounded bg-success-100 px-1.5 py-0.5 text-success-800 dark:bg-success-900/40 dark:text-success-200">TantriCell</span>
                                                    @endif
                                                </div>
                                                @if ($secret['comment'] !== '')
                                                    <div class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">Komentar: {{ $secret['comment'] }}</div>
                                                @endif
                                                @if ($secret['last_logged_out'] !== '')
                                                    <div class="mt-0.5 text-xs text-gray-400">Terakhir putus: {{ $secret['last_logged_out'] }}</div>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">
                                                <x-filament::badge :color="$secret['is_online'] ? 'success' : 'gray'">
                                                    {{ $secret['is_online'] ? 'Online' : 'Offline' }}
                                                </x-filament::badge>
                                                @if ($secret['is_online'] && $secret['active_address'] !== '')
                                                    <div class="mt-1 text-xs text-gray-500">{{ $secret['active_address'] }}</div>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">
                                                @if (! empty($secret['suggestions']))
                                                    <div class="space-y-1.5">
                                                        @foreach ($secret['suggestions'] as $sug)
                                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-primary-200 bg-primary-50/70 px-2.5 py-1.5 text-xs dark:border-primary-800 dark:bg-primary-950/30">
                                                                <div>
                                                                    <strong>{{ $sug['name'] }}</strong> ({{ $sug['code'] }}) · <span class="text-primary-700 dark:text-primary-300">{{ $sug['score'] }}%</span>
                                                                    <div class="text-gray-500">{{ $sug['reason'] }}</div>
                                                                </div>
                                                                <x-filament::button
                                                                    type="button"
                                                                    size="xs"
                                                                    color="primary"
                                                                    wire:click="requestLink({{ $sug['customer_id'] }}, '{{ addslashes($secret['name']) }}')"
                                                                >
                                                                    Konfirmasi Hubungkan
                                                                </x-filament::button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-xs text-gray-400">Tidak ada saran otomatis</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="flex min-w-[220px] flex-col gap-2">
                                                    @if (! empty($overview['unlinked_customers']))
                                                        <div class="flex gap-1.5">
                                                            <select
                                                                wire:model="selectedCustomerForSecret.{{ $secret['name'] }}"
                                                                class="block w-full rounded-lg border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                                                            >
                                                                <option value="">-- Pilih pelanggan --</option>
                                                                @foreach ($overview['unlinked_customers'] as $cust)
                                                                    <option value="{{ $cust['customer_id'] }}">{{ $cust['name'] }} ({{ $cust['code'] }})</option>
                                                                @endforeach
                                                            </select>
                                                            <x-filament::button
                                                                type="button"
                                                                size="xs"
                                                                color="gray"
                                                                wire:click="requestManualLinkFromSecret('{{ addslashes($secret['name']) }}')"
                                                            >
                                                                Pilih
                                                            </x-filament::button>
                                                        </div>
                                                    @endif
                                                    <x-filament::button
                                                        type="button"
                                                        size="xs"
                                                        color="success"
                                                        icon="heroicon-o-user-plus"
                                                        wire:click="openNewCustomerModal('{{ addslashes($secret['name']) }}')"
                                                    >
                                                        Jadikan Pelanggan Baru
                                                    </x-filament::button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @endif

            {{-- TAB 2: Pelanggan Tanpa Secret --}}
            @if ($activeTab === 'customers')
                <x-filament::section>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                            Daftar Pelanggan Tanpa Secret PPPoE
                        </div>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="searchCustomer"
                            placeholder="Cari nama, kode, atau wilayah..."
                            class="w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                        />
                    </div>

                    @if (empty($this->filteredCustomers))
                        <div class="py-8 text-center text-sm text-gray-500">
                            Semua pelanggan sudah memiliki secret PPPoE.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                                        <th class="px-3 py-2">Pelanggan</th>
                                        <th class="px-3 py-2">Saran Secret (Konfirmasi Manual)</th>
                                        <th class="px-3 py-2">Pilih Manual</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach ($this->filteredCustomers as $cust)
                                        <tr wire:key="cust-row-{{ $cust['customer_id'] }}" class="align-top">
                                            <td class="px-3 py-3">
                                                <div class="font-semibold text-gray-900 dark:text-white">{{ $cust['name'] }}</div>
                                                <div class="mt-0.5 text-xs text-gray-500">{{ $cust['code'] }} · {{ $cust['area'] }} · {{ $cust['package'] }}</div>
                                            </td>
                                            <td class="px-3 py-3">
                                                @if (! empty($cust['suggestions']))
                                                    <div class="space-y-1.5">
                                                        @foreach ($cust['suggestions'] as $sug)
                                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-primary-200 bg-primary-50/70 px-2.5 py-1.5 text-xs dark:border-primary-800 dark:bg-primary-950/30">
                                                                <div>
                                                                    <strong>{{ $sug['name'] }}</strong> · <code>{{ $sug['profile'] }}</code> · <span class="text-primary-700 dark:text-primary-300">{{ $sug['score'] }}%</span>
                                                                    <div class="text-gray-500">
                                                                        {{ $sug['is_online'] ? 'Online' : 'Offline' }}
                                                                        @if ($sug['last_logged_out'] !== '') · Putus: {{ $sug['last_logged_out'] }} @endif
                                                                        · {{ $sug['reason'] }}
                                                                    </div>
                                                                </div>
                                                                <x-filament::button
                                                                    type="button"
                                                                    size="xs"
                                                                    color="primary"
                                                                    wire:click="requestLink({{ $cust['customer_id'] }}, '{{ addslashes($sug['name']) }}')"
                                                                >
                                                                    Konfirmasi Hubungkan
                                                                </x-filament::button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-xs text-gray-400">Tidak ada saran otomatis</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">
                                                @if (! empty($overview['unlinked_secrets']))
                                                    <div class="flex min-w-[220px] gap-1.5">
                                                        <select
                                                            wire:model="selectedSecretForCustomer.{{ $cust['customer_id'] }}"
                                                            class="block w-full rounded-lg border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                                                        >
                                                            <option value="">-- Pilih secret --</option>
                                                            @foreach ($overview['unlinked_secrets'] as $sec)
                                                                <option value="{{ $sec['name'] }}">{{ $sec['name'] }} ({{ $sec['profile'] }})</option>
                                                            @endforeach
                                                        </select>
                                                        <x-filament::button
                                                            type="button"
                                                            size="xs"
                                                            color="gray"
                                                            wire:click="requestManualLinkFromCustomer({{ $cust['customer_id'] }})"
                                                        >
                                                            Pilih
                                                        </x-filament::button>
                                                    </div>
                                                @else
                                                    <span class="text-xs text-gray-400">Tidak ada secret kosong</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
