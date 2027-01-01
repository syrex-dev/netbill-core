<x-filament-panels::page>
    <div class="tc-ms-page" x-on:keydown.escape.window="@if ($pendingLink !== null) $wire.cancelPendingLink() @elseif ($newCustomerForm !== null) $wire.cancelNewCustomerModal() @endif">
        {{-- Toolbar Pemilihan Router --}}
        <section class="tc-ms-card">
            <div class="tc-ms-toolbar">
                <div class="tc-ms-router-pick">
                    <label for="matchRouterSelect" class="tc-ms-label">Router MikroTik</label>
                    <select id="matchRouterSelect" wire:model.live="routerId" class="tc-ms-select">
                        <option value="">-- Pilih router --</option>
                        @foreach ($this->routers as $router)
                            <option value="{{ $router->id }}">
                                {{ $router->name }} ({{ $router->host }}){{ $router->read_only ? ' · Baca Saja' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="tc-ms-toolbar-right">
                    <div class="tc-ms-badges">
                        <span class="tc-ms-pill {{ $this->isSimulationMode ? 'tc-ms-pill--info' : 'tc-ms-pill--success' }}">
                            {{ $this->isSimulationMode ? 'Mode Simulasi' : 'Router Asli' }}
                        </span>
                        @if ($this->currentRouter)
                            <span class="tc-ms-pill {{ $this->currentRouter->read_only ? 'tc-ms-pill--warn' : 'tc-ms-pill--danger' }}">
                                {{ $this->currentRouter->read_only ? 'Baca Saja' : 'Baca + Tulis' }}
                            </span>
                        @endif
                    </div>

                    <button
                        type="button"
                        class="tc-ms-btn tc-ms-btn--primary"
                        wire:click="loadOverview"
                        wire:loading.attr="disabled"
                        wire:target="loadOverview"
                        @disabled(! $this->currentRouter)
                    >
                        <x-filament::icon icon="heroicon-o-arrow-path" class="tc-ms-icon" />
                        <span wire:loading.remove wire:target="loadOverview">Muat Ulang Daftar</span>
                        <span wire:loading wire:target="loadOverview">Memuat...</span>
                    </button>
                </div>
            </div>

            <div class="tc-ms-safe-strip">
                <x-filament::icon icon="heroicon-o-shield-check" class="tc-ms-icon tc-ms-safe-icon" />
                <span>
                    <strong>Mode Aman (Hanya Web):</strong> Menghubungkan secret tidak mengubah router MikroTik. Password secret tidak pernah dibaca atau disimpan - semua pasangan wajib Anda konfirmasi.
                </span>
            </div>
        </section>

        @if (! $this->currentRouter)
            <section class="tc-ms-card tc-ms-empty">
                <x-filament::icon icon="heroicon-o-server" class="tc-ms-empty-icon" />
                <div class="tc-ms-empty-title">Belum ada router dipilih</div>
                <p class="tc-ms-empty-text">Pilih router MikroTik di atas untuk mulai mencocokkan secret PPPoE dengan pelanggan.</p>
            </section>
        @elseif ($overview === null)
            <section class="tc-ms-card tc-ms-empty">
                <div class="tc-ms-empty-title">Memuat daftar secret &amp; pelanggan...</div>
            </section>
        @elseif (! $overview['success'])
            <div class="tc-ms-error-box">
                <strong>Gagal membaca router:</strong> {{ $overview['message'] }}
            </div>
        @else
            {{-- KPI Ringkas (dapat diklik untuk lompat tab / filter) --}}
            <div class="tc-ms-kpis">
                <div class="tc-ms-kpi">
                    <span class="tc-ms-kpi-label">Sudah Terhubung</span>
                    <span class="tc-ms-kpi-val is-ok">{{ $overview['linked_count'] }}</span>
                    <span class="tc-ms-kpi-hint">Sinkron di web</span>
                </div>
                <button type="button" wire:click="$set('activeTab', 'secrets'); $set('secretFilter', 'all')" class="tc-ms-kpi tc-ms-kpi--btn {{ $activeTab === 'secrets' && $secretFilter === 'all' ? 'is-selected' : '' }}">
                    <span class="tc-ms-kpi-label">Secret Belum Terhubung</span>
                    <span class="tc-ms-kpi-val is-info">{{ count($overview['unlinked_secrets']) }}</span>
                    <span class="tc-ms-kpi-hint">Lihat daftar</span>
                </button>
                <button type="button" wire:click="$set('activeTab', 'customers')" class="tc-ms-kpi tc-ms-kpi--btn {{ $activeTab === 'customers' ? 'is-selected' : '' }}">
                    <span class="tc-ms-kpi-label">Pelanggan Tanpa Secret</span>
                    <span class="tc-ms-kpi-val is-warn">{{ count($overview['unlinked_customers']) }}</span>
                    <span class="tc-ms-kpi-hint">Lihat daftar</span>
                </button>
                <button type="button" wire:click="$set('activeTab', 'secrets'); $set('secretFilter', 'suggested')" class="tc-ms-kpi tc-ms-kpi--btn {{ $activeTab === 'secrets' && $secretFilter === 'suggested' ? 'is-selected' : '' }}">
                    <span class="tc-ms-kpi-label">Secret Punya Saran</span>
                    <span class="tc-ms-kpi-val is-teal">{{ $this->suggestionCount }}</span>
                    <span class="tc-ms-kpi-hint">Filter saran</span>
                </button>
            </div>

            {{-- Panel Utama: Tab + Filter + Tabel (Desktop) / Kartu (Mobile) --}}
            <section class="tc-ms-card">
                <div class="tc-ms-card-top">
                    <div class="tc-ms-tabs" role="tablist">
                        <button
                            type="button"
                            role="tab"
                            wire:click="$set('activeTab', 'secrets')"
                            class="tc-ms-tab {{ $activeTab === 'secrets' ? 'is-active' : '' }}"
                        >
                            Secret Belum Terhubung
                            <span class="tc-ms-tab-count">{{ count($overview['unlinked_secrets']) }}</span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            wire:click="$set('activeTab', 'customers')"
                            class="tc-ms-tab {{ $activeTab === 'customers' ? 'is-active' : '' }}"
                        >
                            Pelanggan Tanpa Secret
                            <span class="tc-ms-tab-count">{{ count($overview['unlinked_customers']) }}</span>
                        </button>
                    </div>

                    @if ($activeTab === 'secrets')
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="searchSecret"
                            placeholder="Cari secret, profil, komentar..."
                            class="tc-ms-search"
                        />
                    @else
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="searchCustomer"
                            placeholder="Cari nama, kode, wilayah..."
                            class="tc-ms-search"
                        />
                    @endif
                </div>

                @if ($activeTab === 'secrets')
                    {{-- Filter Cepat Secret --}}
                    <div class="tc-ms-filters">
                        @foreach ([
                            'all' => 'Semua',
                            'suggested' => 'Punya Saran',
                            'online' => 'Online',
                            'offline' => 'Offline',
                            'manual' => 'Manual Winbox',
                        ] as $fKey => $fLabel)
                            <button
                                type="button"
                                wire:click="$set('secretFilter', '{{ $fKey }}')"
                                class="tc-ms-chip {{ $secretFilter === $fKey ? 'is-active' : '' }}"
                            >
                                {{ $fLabel }}
                            </button>
                        @endforeach
                    </div>

                    @if (empty($this->filteredSecrets))
                        <div class="tc-ms-empty">
                            <x-filament::icon icon="heroicon-o-check-circle" class="tc-ms-empty-icon" />
                            <div class="tc-ms-empty-title">Tidak ada secret yang cocok</div>
                            <p class="tc-ms-empty-text">Coba ubah filter atau kata kunci pencarian.</p>
                        </div>
                    @else
                        {{-- DESKTOP: Tabel terstruktur --}}
                        <div class="tc-desktop-only tc-ms-table-wrap">
                            <table class="tc-ms-table">
                                <thead>
                                    <tr>
                                        <th>Secret &amp; Info</th>
                                        <th>Status</th>
                                        <th>Saran Kecocokan</th>
                                        <th>Hubungkan Manual / Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->filteredSecrets as $secret)
                                        <tr wire:key="sec-row-{{ md5($secret['name']) }}">
                                            <td>
                                                <div class="tc-ms-name">{{ $secret['name'] }}</div>
                                                <div class="tc-ms-meta-row">
                                                    <code class="tc-ms-code">{{ $secret['profile'] }}</code>
                                                    @if (! $secret['is_managed'])
                                                        <span class="tc-ms-origin is-manual">Manual Winbox</span>
                                                    @else
                                                        <span class="tc-ms-origin is-managed">TantriCell</span>
                                                    @endif
                                                </div>
                                                @if ($secret['comment'] !== '')
                                                    <div class="tc-ms-comment">{{ $secret['comment'] }}</div>
                                                @endif
                                                @if ($secret['last_logged_out'] !== '')
                                                    <div class="tc-ms-logout">Terakhir putus: {{ $secret['last_logged_out'] }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="tc-ms-status {{ $secret['is_online'] ? 'is-online' : 'is-offline' }}">
                                                    <span class="tc-ms-dot"></span>
                                                    {{ $secret['is_online'] ? 'Online' : 'Offline' }}
                                                </span>
                                                @if ($secret['is_online'] && $secret['active_address'] !== '')
                                                    <div class="tc-ms-ip">{{ $secret['active_address'] }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if (! empty($secret['suggestions']))
                                                    <div class="tc-ms-sug-list">
                                                        @foreach ($secret['suggestions'] as $sug)
                                                            <div class="tc-ms-sug">
                                                                <div class="tc-ms-sug-info">
                                                                    <div class="tc-ms-sug-head">
                                                                        <strong>{{ $sug['name'] }}</strong>
                                                                        <span class="tc-ms-score">{{ $sug['score'] }}%</span>
                                                                    </div>
                                                                    <div class="tc-ms-sug-sub">{{ $sug['code'] }} · {{ $sug['reason'] }}</div>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    class="tc-ms-btn tc-ms-btn--primary tc-ms-btn--sm"
                                                                    wire:click="requestLink({{ $sug['customer_id'] }}, '{{ addslashes($secret['name']) }}')"
                                                                >
                                                                    Konfirmasi
                                                                </button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="tc-ms-muted">Tidak ada saran</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="tc-ms-action-col">
                                                    @if (! empty($overview['unlinked_customers']))
                                                        <div class="tc-ms-pick-row">
                                                            <select
                                                                wire:model="selectedCustomerForSecret.{{ $secret['name'] }}"
                                                                class="tc-ms-select tc-ms-select--sm"
                                                            >
                                                                <option value="">-- Pilih pelanggan --</option>
                                                                @foreach ($overview['unlinked_customers'] as $cust)
                                                                    <option value="{{ $cust['customer_id'] }}">{{ $cust['name'] }} ({{ $cust['code'] }})</option>
                                                                @endforeach
                                                            </select>
                                                            <button
                                                                type="button"
                                                                class="tc-ms-btn tc-ms-btn--secondary tc-ms-btn--sm"
                                                                wire:click="requestManualLinkFromSecret('{{ addslashes($secret['name']) }}')"
                                                            >
                                                                Pilih
                                                            </button>
                                                        </div>
                                                    @endif
                                                    <button
                                                        type="button"
                                                        class="tc-ms-btn tc-ms-btn--outline-ok tc-ms-btn--sm"
                                                        wire:click="openNewCustomerModal('{{ addslashes($secret['name']) }}')"
                                                    >
                                                        <x-filament::icon icon="heroicon-o-user-plus" class="tc-ms-icon-sm" />
                                                        <span>Jadikan Pelanggan Baru</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- MOBILE: Kartu tanpa geser samping --}}
                        <div class="tc-mobile-only tc-ms-cards">
                            @foreach ($this->filteredSecrets as $secret)
                                <article wire:key="sec-card-{{ md5($secret['name']) }}" class="tc-ms-item-card">
                                    <div class="tc-ms-item-head">
                                        <div class="tc-ms-item-title-wrap">
                                            <div class="tc-ms-name">{{ $secret['name'] }}</div>
                                            <div class="tc-ms-meta-row">
                                                <code class="tc-ms-code">{{ $secret['profile'] }}</code>
                                                @if (! $secret['is_managed'])
                                                    <span class="tc-ms-origin is-manual">Manual Winbox</span>
                                                @else
                                                    <span class="tc-ms-origin is-managed">TantriCell</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="tc-ms-item-status-wrap">
                                            <span class="tc-ms-status {{ $secret['is_online'] ? 'is-online' : 'is-offline' }}">
                                                <span class="tc-ms-dot"></span>
                                                {{ $secret['is_online'] ? 'Online' : 'Offline' }}
                                            </span>
                                            @if ($secret['is_online'] && $secret['active_address'] !== '')
                                                <div class="tc-ms-ip">{{ $secret['active_address'] }}</div>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($secret['comment'] !== '' || $secret['last_logged_out'] !== '')
                                        <div class="tc-ms-item-notes">
                                            @if ($secret['comment'] !== '')
                                                <div class="tc-ms-comment">{{ $secret['comment'] }}</div>
                                            @endif
                                            @if ($secret['last_logged_out'] !== '')
                                                <div class="tc-ms-logout">Terakhir putus: {{ $secret['last_logged_out'] }}</div>
                                            @endif
                                        </div>
                                    @endif

                                    @if (! empty($secret['suggestions']))
                                        <div class="tc-ms-sug-list">
                                            <div class="tc-ms-sub-lbl">Saran Kecocokan</div>
                                            @foreach ($secret['suggestions'] as $sug)
                                                <div class="tc-ms-sug tc-ms-sug--stack">
                                                    <div class="tc-ms-sug-info">
                                                        <div class="tc-ms-sug-head">
                                                            <strong>{{ $sug['name'] }}</strong>
                                                            <span class="tc-ms-score">{{ $sug['score'] }}%</span>
                                                        </div>
                                                        <div class="tc-ms-sug-sub">{{ $sug['code'] }} · {{ $sug['reason'] }}</div>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        class="tc-ms-btn tc-ms-btn--primary tc-ms-btn--sm tc-ms-btn--block"
                                                        wire:click="requestLink({{ $sug['customer_id'] }}, '{{ addslashes($secret['name']) }}')"
                                                    >
                                                        Konfirmasi Hubungkan
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="tc-ms-action-col">
                                        @if (! empty($overview['unlinked_customers']))
                                            <div class="tc-ms-sub-lbl">Pilih Pelanggan Manual</div>
                                            <div class="tc-ms-pick-row">
                                                <select
                                                    wire:model="selectedCustomerForSecret.{{ $secret['name'] }}"
                                                    class="tc-ms-select tc-ms-select--sm"
                                                >
                                                    <option value="">-- Pilih pelanggan --</option>
                                                    @foreach ($overview['unlinked_customers'] as $cust)
                                                        <option value="{{ $cust['customer_id'] }}">{{ $cust['name'] }} ({{ $cust['code'] }})</option>
                                                    @endforeach
                                                </select>
                                                <button
                                                    type="button"
                                                    class="tc-ms-btn tc-ms-btn--secondary tc-ms-btn--sm"
                                                    wire:click="requestManualLinkFromSecret('{{ addslashes($secret['name']) }}')"
                                                >
                                                    Pilih
                                                </button>
                                            </div>
                                        @endif
                                        <button
                                            type="button"
                                            class="tc-ms-btn tc-ms-btn--outline-ok tc-ms-btn--sm tc-ms-btn--block"
                                            wire:click="openNewCustomerModal('{{ addslashes($secret['name']) }}')"
                                        >
                                            <x-filament::icon icon="heroicon-o-user-plus" class="tc-ms-icon-sm" />
                                            <span>Jadikan Pelanggan Baru</span>
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                @else
                    {{-- TAB 2: Pelanggan Tanpa Secret --}}
                    @if (empty($this->filteredCustomers))
                        <div class="tc-ms-empty">
                            <x-filament::icon icon="heroicon-o-check-circle" class="tc-ms-empty-icon" />
                            <div class="tc-ms-empty-title">Semua pelanggan sudah terhubung</div>
                            <p class="tc-ms-empty-text">Tidak ada pelanggan tanpa secret PPPoE yang cocok dengan pencarian.</p>
                        </div>
                    @else
                        {{-- DESKTOP: Tabel pelanggan --}}
                        <div class="tc-desktop-only tc-ms-table-wrap">
                            <table class="tc-ms-table">
                                <thead>
                                    <tr>
                                        <th>Pelanggan</th>
                                        <th>Saran Secret</th>
                                        <th>Pilih Secret Manual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->filteredCustomers as $cust)
                                        <tr wire:key="cust-row-{{ $cust['customer_id'] }}">
                                            <td>
                                                <div class="tc-ms-name">{{ $cust['name'] }}</div>
                                                <div class="tc-ms-comment">{{ $cust['code'] }} · {{ $cust['area'] }} · {{ $cust['package'] }}</div>
                                            </td>
                                            <td>
                                                @if (! empty($cust['suggestions']))
                                                    <div class="tc-ms-sug-list">
                                                        @foreach ($cust['suggestions'] as $sug)
                                                            <div class="tc-ms-sug">
                                                                <div class="tc-ms-sug-info">
                                                                    <div class="tc-ms-sug-head">
                                                                        <strong>{{ $sug['name'] }}</strong>
                                                                        <code class="tc-ms-code">{{ $sug['profile'] }}</code>
                                                                        <span class="tc-ms-score">{{ $sug['score'] }}%</span>
                                                                    </div>
                                                                    <div class="tc-ms-sug-sub">
                                                                        {{ $sug['is_online'] ? 'Online' : 'Offline' }}
                                                                        @if ($sug['last_logged_out'] !== '') · Putus: {{ $sug['last_logged_out'] }} @endif
                                                                        · {{ $sug['reason'] }}
                                                                    </div>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    class="tc-ms-btn tc-ms-btn--primary tc-ms-btn--sm"
                                                                    wire:click="requestLink({{ $cust['customer_id'] }}, '{{ addslashes($sug['name']) }}')"
                                                                >
                                                                    Konfirmasi
                                                                </button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="tc-ms-muted">Tidak ada saran</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if (! empty($overview['unlinked_secrets']))
                                                    <div class="tc-ms-pick-row">
                                                        <select
                                                            wire:model="selectedSecretForCustomer.{{ $cust['customer_id'] }}"
                                                            class="tc-ms-select tc-ms-select--sm"
                                                        >
                                                            <option value="">-- Pilih secret --</option>
                                                            @foreach ($overview['unlinked_secrets'] as $sec)
                                                                <option value="{{ $sec['name'] }}">{{ $sec['name'] }} ({{ $sec['profile'] }})</option>
                                                            @endforeach
                                                        </select>
                                                        <button
                                                            type="button"
                                                            class="tc-ms-btn tc-ms-btn--secondary tc-ms-btn--sm"
                                                            wire:click="requestManualLinkFromCustomer({{ $cust['customer_id'] }})"
                                                        >
                                                            Pilih
                                                        </button>
                                                    </div>
                                                @else
                                                    <span class="tc-ms-muted">Tidak ada secret kosong</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- MOBILE: Kartu pelanggan tanpa geser samping --}}
                        <div class="tc-mobile-only tc-ms-cards">
                            @foreach ($this->filteredCustomers as $cust)
                                <article wire:key="cust-card-{{ $cust['customer_id'] }}" class="tc-ms-item-card">
                                    <div>
                                        <div class="tc-ms-name">{{ $cust['name'] }}</div>
                                        <div class="tc-ms-comment">{{ $cust['code'] }} · {{ $cust['area'] }} · {{ $cust['package'] }}</div>
                                    </div>

                                    @if (! empty($cust['suggestions']))
                                        <div class="tc-ms-sug-list">
                                            <div class="tc-ms-sub-lbl">Saran Secret</div>
                                            @foreach ($cust['suggestions'] as $sug)
                                                <div class="tc-ms-sug tc-ms-sug--stack">
                                                    <div class="tc-ms-sug-info">
                                                        <div class="tc-ms-sug-head">
                                                            <strong>{{ $sug['name'] }}</strong>
                                                            <code class="tc-ms-code">{{ $sug['profile'] }}</code>
                                                            <span class="tc-ms-score">{{ $sug['score'] }}%</span>
                                                        </div>
                                                        <div class="tc-ms-sug-sub">
                                                            {{ $sug['is_online'] ? 'Online' : 'Offline' }}
                                                            @if ($sug['last_logged_out'] !== '') · Putus: {{ $sug['last_logged_out'] }} @endif
                                                            · {{ $sug['reason'] }}
                                                        </div>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        class="tc-ms-btn tc-ms-btn--primary tc-ms-btn--sm tc-ms-btn--block"
                                                        wire:click="requestLink({{ $cust['customer_id'] }}, '{{ addslashes($sug['name']) }}')"
                                                    >
                                                        Konfirmasi Hubungkan
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if (! empty($overview['unlinked_secrets']))
                                        <div class="tc-ms-action-col">
                                            <div class="tc-ms-sub-lbl">Pilih Secret Manual</div>
                                            <div class="tc-ms-pick-row">
                                                <select
                                                    wire:model="selectedSecretForCustomer.{{ $cust['customer_id'] }}"
                                                    class="tc-ms-select tc-ms-select--sm"
                                                >
                                                    <option value="">-- Pilih secret --</option>
                                                    @foreach ($overview['unlinked_secrets'] as $sec)
                                                        <option value="{{ $sec['name'] }}">{{ $sec['name'] }} ({{ $sec['profile'] }})</option>
                                                    @endforeach
                                                </select>
                                                <button
                                                    type="button"
                                                    class="tc-ms-btn tc-ms-btn--secondary tc-ms-btn--sm"
                                                    wire:click="requestManualLinkFromCustomer({{ $cust['customer_id'] }})"
                                                >
                                                    Pilih
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>
        @endif

        {{-- MODAL KONFIRMASI HUBUNGKAN (Centered Desktop / Bottom Sheet Mobile) --}}
        @if ($pendingLink !== null)
            <div class="tc-ms-backdrop" wire:click.self="cancelPendingLink" role="dialog" aria-modal="true" aria-label="Konfirmasi Hubungkan Secret">
                <div class="tc-ms-modal">
                    <div class="tc-ms-modal-head">
                        <div>
                            <h3 class="tc-ms-modal-title">Konfirmasi Hubungkan Secret</h3>
                            <p class="tc-ms-modal-sub">Hanya menyimpan data di web - router MikroTik tidak diubah.</p>
                        </div>
                        <button type="button" class="tc-ms-close" wire:click="cancelPendingLink" aria-label="Tutup">×</button>
                    </div>

                    <div class="tc-ms-pair-box">
                        <div class="tc-ms-pair-side">
                            <span class="tc-ms-pair-lbl">Pelanggan</span>
                            <div class="tc-ms-pair-main">{{ $pendingLink['customer_name'] }}</div>
                            <div class="tc-ms-pair-sub">{{ $pendingLink['customer_code'] }}</div>
                        </div>
                        <div class="tc-ms-pair-arrow" aria-hidden="true">→</div>
                        <div class="tc-ms-pair-side">
                            <span class="tc-ms-pair-lbl">Secret PPPoE</span>
                            <div class="tc-ms-pair-main tc-ms-mono">{{ $pendingLink['secret_name'] }}</div>
                            <div class="tc-ms-pair-sub">
                                Profil: <code>{{ $pendingLink['secret_profile'] }}</code> · {{ $pendingLink['is_online'] ? 'Online' : 'Offline' }}
                            </div>
                        </div>
                    </div>

                    @if ($pendingLink['last_logged_out'] !== '')
                        <div class="tc-ms-modal-meta">Terakhir putus: <strong>{{ $pendingLink['last_logged_out'] }}</strong></div>
                    @endif

                    @if (! $pendingLink['is_managed'])
                        <div class="tc-ms-warn-box">
                            Secret ini tidak memiliki penanda <strong>TantriCell</strong> (kemungkinan buatan Winbox). Menghubungkan tetap aman. Saat isolir manual nanti, sistem akan meminta konfirmasi ulang beserta nama pelanggan dan nama secret.
                        </div>
                    @endif

                    <div class="tc-ms-modal-actions">
                        <button type="button" class="tc-ms-btn tc-ms-btn--secondary" wire:click="cancelPendingLink">
                            Batal
                        </button>
                        <button type="button" class="tc-ms-btn tc-ms-btn--primary" wire:click="confirmLink" wire:loading.attr="disabled">
                            <x-filament::icon icon="heroicon-o-check" class="tc-ms-icon" />
                            <span wire:loading.remove wire:target="confirmLink">Ya, Hubungkan Sekarang</span>
                            <span wire:loading wire:target="confirmLink">Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- MODAL JADIKAN SECRET SEBAGAI PELANGGAN BARU --}}
        @if ($newCustomerForm !== null)
            <div class="tc-ms-backdrop" wire:click.self="cancelNewCustomerModal" role="dialog" aria-modal="true" aria-label="Buat Pelanggan Baru">
                <div class="tc-ms-modal tc-ms-modal--lg">
                    <div class="tc-ms-modal-head">
                        <div>
                            <h3 class="tc-ms-modal-title">Jadikan '{{ $newCustomerForm['username'] }}' Pelanggan Baru</h3>
                            <p class="tc-ms-modal-sub">Menggunakan ulang alur impor Fase 10. Router tidak diubah.</p>
                        </div>
                        <button type="button" class="tc-ms-close" wire:click="cancelNewCustomerModal" aria-label="Tutup">×</button>
                    </div>

                    <div class="tc-ms-form-grid">
                        <div class="tc-ms-field">
                            <label class="tc-ms-label">Nama Pelanggan</label>
                            <input type="text" wire:model="newCustomerForm.name" class="tc-ms-input" />
                        </div>
                        <div class="tc-ms-field">
                            <label class="tc-ms-label">Nomor WhatsApp</label>
                            <input type="tel" wire:model="newCustomerForm.phone" class="tc-ms-input tc-ms-mono" />
                        </div>
                        <div class="tc-ms-field">
                            <label class="tc-ms-label">Paket Internet</label>
                            <select wire:model="newCustomerForm.package_id" class="tc-ms-select">
                                @foreach ($this->packages as $pkg)
                                    <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps · {{ $pkg->pppoe_profile }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="tc-ms-field">
                            <label class="tc-ms-label">Tanggal Jatuh Tempo (1–31)</label>
                            <input type="number" min="1" max="31" wire:model="newCustomerForm.due_day" class="tc-ms-input" />
                        </div>
                        <div class="tc-ms-field tc-ms-span-2">
                            <label class="tc-ms-label">Alamat Pemasangan</label>
                            <input type="text" wire:model="newCustomerForm.address" class="tc-ms-input" />
                        </div>
                    </div>

                    <div class="tc-ms-modal-actions">
                        <button type="button" class="tc-ms-btn tc-ms-btn--secondary" wire:click="cancelNewCustomerModal">
                            Batal
                        </button>
                        <button type="button" class="tc-ms-btn tc-ms-btn--ok" wire:click="confirmCreateCustomerFromSecret" wire:loading.attr="disabled">
                            <x-filament::icon icon="heroicon-o-user-plus" class="tc-ms-icon" />
                            <span wire:loading.remove wire:target="confirmCreateCustomerFromSecret">Buat Pelanggan Baru</span>
                            <span wire:loading wire:target="confirmCreateCustomerFromSecret">Membuat...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
