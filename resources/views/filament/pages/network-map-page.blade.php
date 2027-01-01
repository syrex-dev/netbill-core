<x-filament-panels::page>
    @php
        $stats = $this->networkStats;
        $odpMarkers = $this->odpMarkers;
        $customerMarkers = $this->customerMarkers;
        $leadMarkers = $this->leadMarkers;
        $areas = $this->areaOptions;

        $defaultSatUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
        $rawSatUrl = trim((string) config('services.map.satellite_tile_url', $defaultSatUrl));
        $satelliteTileUrl = ($rawSatUrl !== '' && str_starts_with($rawSatUrl, 'https://')) ? $rawSatUrl : $defaultSatUrl;
        $satelliteAttribution = (string) config('services.map.satellite_attribution', 'Imagery &copy; Esri');
        $satelliteMaxNativeZoom = max(10, min(21, (int) config('services.map.satellite_max_native_zoom', 17)));
        $mapPayload = [
            'odps' => $odpMarkers,
            'customers' => $customerMarkers,
            'leads' => $leadMarkers,
            'satTileUrl' => $satelliteTileUrl,
            'satAttribution' => $satelliteAttribution,
            'satMaxNativeZoom' => $satelliteMaxNativeZoom,
        ];
    @endphp

    <style>
        .tc-nm-kpis {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 1024px) {
            .tc-nm-kpis {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }
        .tc-nm-kpi {
            border-radius: 0.85rem;
            border: 1px solid rgba(148, 163, 184, 0.24);
            background: rgba(255, 255, 255, 0.96);
            padding: 0.85rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }
        .dark .tc-nm-kpi {
            background: #141820;
            border-color: rgba(148, 163, 184, 0.16);
        }
        .tc-nm-kpi-label {
            font-size: 0.73rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .dark .tc-nm-kpi-label { color: #94a3b8; }
        .tc-nm-kpi-val {
            font-size: 1.45rem;
            line-height: 1.2;
            font-weight: 800;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .dark .tc-nm-kpi-val { color: #f1f5f9; }
        .tc-nm-kpi-sub {
            font-size: 0.75rem;
            color: #64748b;
        }
        .dark .tc-nm-kpi-sub { color: #94a3b8; }
        .tc-nm-kpi-bar {
            margin-top: 0.25rem;
            height: 0.35rem;
            width: 100%;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.2);
            overflow: hidden;
        }
        .tc-nm-kpi-bar > span {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: #0284c7;
        }
        .tc-nm-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 0.75rem;
        }
        .tc-nm-search {
            flex: 1 1 220px;
            min-width: 180px;
            padding: 0.48rem 0.75rem;
            border-radius: 0.6rem;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background: #fff;
            color: #0f172a;
            font-size: 0.84rem;
        }
        .dark .tc-nm-search {
            background: #0f131a;
            border-color: rgba(148, 163, 184, 0.25);
            color: #f1f5f9;
        }
        .tc-nm-select {
            padding: 0.48rem 0.7rem;
            border-radius: 0.6rem;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background: #fff;
            color: #0f172a;
            font-size: 0.84rem;
            min-width: 165px;
        }
        .dark .tc-nm-select {
            background: #0f131a;
            border-color: rgba(148, 163, 184, 0.25);
            color: #f1f5f9;
        }
        .tc-nm-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-bottom: 0.75rem;
            align-items: center;
        }
        .tc-nm-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            padding: 0.34rem 0.7rem;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.3);
            background: transparent;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .tc-nm-pill {
            color: #cbd5e1;
            border-color: rgba(148, 163, 184, 0.22);
        }
        .tc-nm-pill.is-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }
        .dark .tc-nm-pill.is-active {
            background: #0284c7;
            border-color: #0284c7;
            color: #fff;
        }
        .tc-nm-dot {
            width: 0.55rem;
            height: 0.55rem;
            border-radius: 999px;
            display: inline-block;
        }
        .tc-nm-dot-sq {
            width: 0.6rem;
            height: 0.6rem;
            border-radius: 2px;
            display: inline-block;
        }
        .tc-nm-dot-dia {
            width: 0.55rem;
            height: 0.55rem;
            transform: rotate(45deg);
            border-radius: 1px;
            display: inline-block;
        }
        .tc-nm-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.44rem 0.72rem;
            border-radius: 0.6rem;
            border: 1px solid rgba(148, 163, 184, 0.32);
            background: #fff;
            color: #1e293b;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
        }
        .dark .tc-nm-btn {
            background: #1a202c;
            border-color: rgba(148, 163, 184, 0.25);
            color: #e2e8f0;
        }
        .tc-nm-btn.is-on {
            border-color: #0284c7;
            background: rgba(2, 132, 199, 0.12);
            color: #0369a1;
        }
        .dark .tc-nm-btn.is-on {
            color: #7dd3fc;
            border-color: #38bdf8;
        }
        #tc-network-map {
            height: 360px;
            width: 100%;
            border-radius: 0.85rem;
            border: 1px solid rgba(148, 163, 184, 0.28);
            z-index: 1;
        }
        @media (min-width: 768px) {
            #tc-network-map {
                height: 520px;
            }
        }
        .tc-nm-legend {
            margin-top: 0.65rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem 1.15rem;
            font-size: 0.76rem;
            color: #64748b;
            align-items: center;
        }
        .dark .tc-nm-legend { color: #94a3b8; }
        .tc-nm-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .tc-nm-odp-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 7px;
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.35);
        }
        .tc-nm-lead-icon {
            width: 14px;
            height: 14px;
            background: #f59e0b;
            border: 2px solid #fff;
            border-radius: 2px;
            transform: rotate(45deg);
            box-shadow: 0 2px 5px rgba(15, 23, 42, 0.35);
        }
        .tc-nm-pop {
            font-size: 12.5px;
            line-height: 1.45;
            min-width: 205px;
            color: #0f172a;
        }
        .tc-nm-pop-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .tc-nm-pop-meta {
            font-size: 11.5px;
            color: #475569;
            margin-bottom: 6px;
        }
        .tc-nm-pop-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 11.8px;
            padding: 2px 0;
        }
        .tc-nm-pop-actions {
            margin-top: 8px;
            padding-top: 7px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .tc-nm-pop-link {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11.2px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            background: #f8fafc;
        }
        .tc-nm-pop-link.is-primary {
            background: #0284c7;
            border-color: #0284c7;
            color: #fff;
        }
        .tc-nm-pop-link.is-wa {
            background: #16a34a;
            border-color: #16a34a;
            color: #fff;
        }
        .tc-nm-odp-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.7rem;
        }
        @media (min-width: 768px) {
            .tc-nm-odp-grid {
                display: none;
            }
        }
        .tc-nm-odp-card {
            border-radius: 0.75rem;
            border: 1px solid rgba(148, 163, 184, 0.24);
            padding: 0.85rem;
            background: rgba(248, 250, 252, 0.6);
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .dark .tc-nm-odp-card {
            background: rgba(15, 19, 26, 0.7);
            border-color: rgba(148, 163, 184, 0.16);
        }
        .tc-nm-table-wrap {
            display: none;
        }
        @media (min-width: 768px) {
            .tc-nm-table-wrap {
                display: block;
            }
        }
        .tc-nm-port-bar {
            height: 6px;
            width: 84px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.24);
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
        }
        .tc-nm-port-bar > span {
            display: block;
            height: 100%;
            border-radius: 999px;
        }
        #tc-network-map.tc-nm-picking {
            cursor: crosshair !important;
        }
        .tc-nm-picker-bar {
            margin-top: 0.7rem;
            padding: 0.65rem 0.85rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(2, 132, 199, 0.35);
            background: rgba(2, 132, 199, 0.06);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.55rem 0.85rem;
            font-size: 0.82rem;
        }
        .dark .tc-nm-picker-bar {
            background: rgba(2, 132, 199, 0.12);
            border-color: rgba(56, 189, 248, 0.3);
        }
        .tc-nm-picker-coords {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.83rem;
            font-weight: 700;
            color: #0f172a;
        }
        .dark .tc-nm-picker-coords { color: #f1f5f9; }
        .tc-nm-picker-pin {
            width: 18px;
            height: 18px;
            border-radius: 999px 999px 999px 0;
            background: #e11d48;
            border: 2px solid #fff;
            transform: rotate(-45deg);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.4);
        }
    </style>

    <div class="space-y-5">
        {{-- KPI Ringkasan Jaringan --}}
        <div class="tc-nm-kpis">
            <div class="tc-nm-kpi">
                <span class="tc-nm-kpi-label">Kapasitas ODP</span>
                <span class="tc-nm-kpi-val">{{ $stats['used_ports'] }}/{{ $stats['total_ports'] }}</span>
                <span class="tc-nm-kpi-sub">{{ $stats['odp_count'] }} ODP &middot; sisa {{ $stats['available_ports'] }} port</span>
                <div class="tc-nm-kpi-bar"><span @style(["width: {$stats['port_pct']}%"])></span></div>
            </div>
            <div class="tc-nm-kpi">
                <span class="tc-nm-kpi-label">Online</span>
                <span class="tc-nm-kpi-val" style="color:#16a34a;">{{ $stats['online'] }}</span>
                <span class="tc-nm-kpi-sub">Pelanggan aktif terhubung</span>
            </div>
            <div class="tc-nm-kpi">
                <span class="tc-nm-kpi-label">Offline</span>
                <span class="tc-nm-kpi-val" style="color:#64748b;">{{ $stats['offline'] }}</span>
                <span class="tc-nm-kpi-sub">Aktif tetapi belum online</span>
            </div>
            <div class="tc-nm-kpi">
                <span class="tc-nm-kpi-label">Isolir</span>
                <span class="tc-nm-kpi-val" style="color:#dc2626;">{{ $stats['isolated'] }}</span>
                <span class="tc-nm-kpi-sub">Menunggak / dibatasi</span>
            </div>
            <div class="tc-nm-kpi">
                <span class="tc-nm-kpi-label">Calon Pasang</span>
                <span class="tc-nm-kpi-val" style="color:#d97706;">{{ $stats['leads'] }}</span>
                <span class="tc-nm-kpi-sub">Lead baru / terjadwal</span>
            </div>
        </div>

        {{-- Peta Interaktif --}}
        <x-filament::section>
            <x-slot name="heading">Peta Lokasi ODP, Pelanggan &amp; Calon Pasang</x-slot>
            <x-slot name="description">
                {{ $stats['odp_count'] }} ODP, {{ $stats['customer_count'] }} pelanggan, dan {{ $stats['leads'] }} calon pasang ber-GPS.
                Link daftar publik: <a href="{{ route('public.register') }}" target="_blank" class="font-medium text-primary-600 underline">{{ url('/daftar') }}</a>
            </x-slot>

            @if (empty($odpMarkers) && empty($customerMarkers) && empty($leadMarkers))
                <div class="rounded-lg border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500">
                    Belum ada ODP atau pelanggan yang diisi koordinat Latitude &amp; Longitude. Tambahkan koordinat pada menu <strong>ODP &amp; Port</strong> atau <strong>Daftar Pelanggan</strong>.
                </div>
            @else
                <div class="tc-nm-toolbar">
                    <input type="search" id="nmSearch" class="tc-nm-search" placeholder="Cari pelanggan, kode, PPPoE, ODP, atau alamat..." aria-label="Cari di peta">
                    <select id="nmAreaFilter" class="tc-nm-select" aria-label="Filter wilayah">
                        <option value="">Semua Wilayah</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area['id'] }}">{{ $area['name'] }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="nmToggleLines" class="tc-nm-btn is-on" aria-pressed="true">Jalur ODP</button>
                    <button type="button" id="nmToggleSatellite" class="tc-nm-btn" aria-pressed="false">Satelit</button>
                    <button type="button" id="nmPickCoord" class="tc-nm-btn" aria-pressed="false">Ambil Koordinat</button>
                    <button type="button" id="nmResetZoom" class="tc-nm-btn">Reset Zoom</button>
                </div>

                <div class="tc-nm-pills" role="group" aria-label="Filter status peta">
                    <button type="button" class="tc-nm-pill is-active" data-nm-status="all">Semua</button>
                    <button type="button" class="tc-nm-pill" data-nm-status="online"><span class="tc-nm-dot" style="background:#16a34a;"></span> Online ({{ $stats['online'] }})</button>
                    <button type="button" class="tc-nm-pill" data-nm-status="offline"><span class="tc-nm-dot" style="background:#64748b;"></span> Offline ({{ $stats['offline'] }})</button>
                    <button type="button" class="tc-nm-pill" data-nm-status="isolated"><span class="tc-nm-dot" style="background:#dc2626;"></span> Isolir ({{ $stats['isolated'] }})</button>
                    <button type="button" class="tc-nm-pill" data-nm-status="leads"><span class="tc-nm-dot-dia" style="background:#f59e0b;"></span> Calon Pasang ({{ $stats['leads'] }})</button>
                    <button type="button" class="tc-nm-pill" data-nm-status="odp_only"><span class="tc-nm-dot-sq" style="background:#0284c7;"></span> ODP Saja</button>
                    <span id="nmMatchCounter" style="margin-left:auto;font-size:0.76rem;color:#64748b;"></span>
                </div>

                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
                <div id="tc-network-map" wire:ignore></div>

                <div id="nmSatHint" hidden style="margin-top:0.55rem;padding:0.45rem 0.75rem;border-radius:0.6rem;border:1px solid rgba(148,163,184,0.3);background:rgba(148,163,184,0.1);font-size:0.76rem;color:#475569;">
                    Detail satelit gratis saat ini tajam s/d zoom {{ $satelliteMaxNativeZoom }}. Untuk melihat atap rumah lebih tajam, klik tombol <strong>Google Maps</strong> pada popup titik peta, atau atur <code>MAP_SATELLITE_TILE_URL</code> di <code>.env</code>.
                </div>

                <div id="nmPickerBar" class="tc-nm-picker-bar" hidden>
                    <span id="nmPickerStatus" style="color:#0369a1;font-weight:600;">Mode Ambil Koordinat aktif: klik titik mana saja di peta.</span>
                    <span id="nmPickerValue" class="tc-nm-picker-coords" hidden></span>
                    <span id="nmPickerHover" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:0.75rem;color:#64748b;margin-left:auto;"></span>
                    <div id="nmPickerActions" style="display:none;gap:0.4rem;flex-wrap:wrap;margin-left:auto;">
                        <button type="button" id="nmCopyBoth" class="tc-nm-btn is-on">Salin Lat, Lng</button>
                        <button type="button" id="nmCopyLat" class="tc-nm-btn">Salin Lat</button>
                        <button type="button" id="nmCopyLng" class="tc-nm-btn">Salin Lng</button>
                        <a id="nmOpenGmaps" class="tc-nm-btn" href="#" target="_blank" rel="noopener">Google Maps</a>
                        <button type="button" id="nmClearPin" class="tc-nm-btn">Hapus Pin</button>
                    </div>
                </div>

                <div class="tc-nm-legend">
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot-sq" style="background:#0284c7;"></span> ODP Tersedia</span>
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot-sq" style="background:#f59e0b;"></span> ODP Hampir Penuh (&ge;80%)</span>
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot-sq" style="background:#dc2626;"></span> ODP Penuh</span>
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot" style="background:#16a34a;"></span> Online</span>
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot" style="background:#64748b;"></span> Offline</span>
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot" style="background:#dc2626;"></span> Isolir</span>
                    <span class="tc-nm-legend-item"><span class="tc-nm-dot-dia" style="background:#f59e0b;"></span> Calon Pasang</span>
                </div>

                <div id="nm-map-data" hidden data-payload="{{ json_encode($mapPayload) }}"></div>
                <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
                <script>
                    (function () {
                        const dataEl = document.getElementById('nm-map-data');
                        let payload = {};
                        try {
                            payload = JSON.parse(dataEl?.dataset.payload || '{}');
                        } catch (e) {
                            return;
                        }
                        const odps = Array.isArray(payload.odps) ? payload.odps : [];
                        const customers = Array.isArray(payload.customers) ? payload.customers : [];
                        const leads = Array.isArray(payload.leads) ? payload.leads : [];
                        const first = odps[0] || customers[0] || leads[0];
                        if (!first || typeof L === 'undefined') return;

                        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (ch) => ({
                            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                        }[ch]));

                        const satTileUrl = String(payload.satTileUrl || '');
                        const satAttribution = String(payload.satAttribution || 'Imagery &copy; Esri');
                        const satMaxNativeZoom = Number(payload.satMaxNativeZoom || 17);

                        const map = L.map('tc-network-map', { maxZoom: 20 }).setView([first.lat, first.lng], 15);
                        const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxNativeZoom: 19,
                            maxZoom: 20,
                            attribution: '&copy; OpenStreetMap'
                        });
                        const satLayer = L.tileLayer(satTileUrl, {
                            maxNativeZoom: satMaxNativeZoom,
                            maxZoom: 20,
                            attribution: satAttribution
                        });
                        streetLayer.addTo(map);

                        const linesGroup = L.layerGroup().addTo(map);
                        const odpGroup = L.layerGroup().addTo(map);
                        const customerGroup = L.layerGroup().addTo(map);
                        const leadGroup = L.layerGroup().addTo(map);

                        const odpById = {};
                        const state = {
                            search: '',
                            areaId: '',
                            status: 'all',
                            showLines: true,
                            satellite: false,
                        };

                        function odpColor(o) {
                            if (o.available === 0) return '#dc2626';
                            if (o.utilization >= 80) return '#f59e0b';
                            return '#0284c7';
                        }

                        function render(fitAfter = false) {
                            linesGroup.clearLayers();
                            odpGroup.clearLayers();
                            customerGroup.clearLayers();
                            leadGroup.clearLayers();

                            const q = state.search.trim().toLowerCase();
                            const areaFilter = state.areaId;
                            const bounds = [];
                            let visibleCust = 0;
                            let visibleOdp = 0;
                            let visibleLead = 0;

                            odps.forEach((o) => {
                                if (areaFilter && String(o.area_id) !== areaFilter) return;
                                const hay = `${o.code} ${o.name} ${o.area} ${o.notes}`.toLowerCase();
                                if (q && !hay.includes(q) && state.status === 'odp_only') return;

                                const col = odpColor(o);
                                const icon = L.divIcon({
                                    className: '',
                                    html: `<div class="tc-nm-odp-icon" style="background:${col};" title="${esc(o.code)}">${o.used}</div>`,
                                    iconSize: [26, 26],
                                    iconAnchor: [13, 13],
                                });

                                const marker = L.marker([o.lat, o.lng], { icon })
                                    .bindPopup(
                                        `<div class="tc-nm-pop">`
                                        + `<div class="tc-nm-pop-title">ODP ${esc(o.code)}</div>`
                                        + `<div class="tc-nm-pop-meta">${esc(o.name)} &middot; ${esc(o.area)}</div>`
                                        + `<div class="tc-nm-pop-row"><span>Kapasitas Port</span><strong>${o.used} / ${o.total} (sisa ${o.available})</strong></div>`
                                        + `<div class="tc-nm-pop-row"><span>Online / Isolir</span><strong>${o.online} online &middot; ${o.isolated} isolir</strong></div>`
                                        + (o.notes ? `<div class="tc-nm-pop-row"><span>Lokasi</span><span>${esc(o.notes)}</span></div>` : '')
                                        + `<div class="tc-nm-pop-actions">`
                                        + `<a class="tc-nm-pop-link is-primary" href="${esc(o.edit_url)}">Kelola ODP</a>`
                                        + `<a class="tc-nm-pop-link" href="https://maps.google.com/?q=${o.lat},${o.lng}" target="_blank" rel="noopener">Google Maps</a>`
                                        + `</div></div>`
                                    );

                                if (!q || hay.includes(q) || state.status === 'all' || state.status === 'odp_only') {
                                    marker.addTo(odpGroup);
                                    odpById[o.id] = marker;
                                    bounds.push([o.lat, o.lng]);
                                    visibleOdp++;
                                }
                            });

                            if (state.status !== 'odp_only' && state.status !== 'leads') {
                                customers.forEach((c) => {
                                    if (areaFilter && String(c.area_id) !== areaFilter) return;
                                    if (state.status === 'online' && (!c.is_online || c.status === 'stopped')) return;
                                    if (state.status === 'offline' && (c.is_online || c.status !== 'active')) return;
                                    if (state.status === 'isolated' && c.status !== 'isolated') return;

                                    const hay = `${c.name} ${c.code} ${c.pppoe} ${c.odp_code} ${c.area} ${c.address} ${c.package}`.toLowerCase();
                                    if (q && !hay.includes(q)) return;

                                    const color = c.status === 'isolated'
                                        ? '#dc2626'
                                        : (c.status === 'stopped' ? '#334155' : (c.is_online ? '#16a34a' : '#64748b'));

                                    if (state.showLines && c.odp_lat !== null && c.odp_lng !== null) {
                                        L.polyline([[c.odp_lat, c.odp_lng], [c.lat, c.lng]], {
                                            color,
                                            weight: c.status === 'isolated' ? 2 : 1.5,
                                            opacity: 0.45,
                                            dashArray: c.is_online ? null : '5 5',
                                        }).addTo(linesGroup);
                                    }

                                    const marker = L.circleMarker([c.lat, c.lng], {
                                        radius: c.status === 'isolated' ? 7 : 6,
                                        color: '#ffffff',
                                        weight: 1.8,
                                        fillColor: color,
                                        fillOpacity: 0.95,
                                    }).bindPopup(
                                        `<div class="tc-nm-pop">`
                                        + `<div class="tc-nm-pop-title">${esc(c.name)}</div>`
                                        + `<div class="tc-nm-pop-meta">${esc(c.code)} &middot; ${esc(c.package)}</div>`
                                        + `<div class="tc-nm-pop-row"><span>Status</span><strong>${esc(c.status_label)} &middot; ${c.is_online ? 'Online' : 'Offline'}</strong></div>`
                                        + `<div class="tc-nm-pop-row"><span>ODP / Port</span><strong>${esc(c.odp_code)}${c.odp_port ? ' (Port ' + esc(c.odp_port) + ')' : ''}</strong></div>`
                                        + (c.ip ? `<div class="tc-nm-pop-row"><span>IP</span><span style="font-family:monospace;">${esc(c.ip)}</span></div>` : '')
                                        + (c.address ? `<div class="tc-nm-pop-row"><span>Alamat</span><span>${esc(c.address)}</span></div>` : '')
                                        + `<div class="tc-nm-pop-actions">`
                                        + `<a class="tc-nm-pop-link is-primary" href="${esc(c.view_url)}">Detail</a>`
                                        + (c.phone ? `<a class="tc-nm-pop-link is-wa" href="https://wa.me/${esc(c.phone)}" target="_blank" rel="noopener">WA</a>` : '')
                                        + `<a class="tc-nm-pop-link" href="https://maps.google.com/?q=${c.lat},${c.lng}" target="_blank" rel="noopener">Maps</a>`
                                        + `</div></div>`
                                    ).addTo(customerGroup);

                                    bounds.push([c.lat, c.lng]);
                                    visibleCust++;
                                });
                            }

                            if (state.status === 'all' || state.status === 'leads') {
                                leads.forEach((l) => {
                                    if (areaFilter && String(l.area_id) !== areaFilter) return;
                                    const hay = `${l.name} ${l.address} ${l.area} ${l.package}`.toLowerCase();
                                    if (q && !hay.includes(q)) return;

                                    const icon = L.divIcon({
                                        className: '',
                                        html: '<div class="tc-nm-lead-icon"></div>',
                                        iconSize: [14, 14],
                                        iconAnchor: [7, 7],
                                    });

                                    L.marker([l.lat, l.lng], { icon })
                                        .bindPopup(
                                            `<div class="tc-nm-pop">`
                                            + `<div class="tc-nm-pop-title">${esc(l.name)}</div>`
                                            + `<div class="tc-nm-pop-meta">Calon Pasang &middot; ${esc(l.status_label)}</div>`
                                            + `<div class="tc-nm-pop-row"><span>Paket</span><strong>${esc(l.package)}</strong></div>`
                                            + `<div class="tc-nm-pop-row"><span>Wilayah</span><span>${esc(l.area)}</span></div>`
                                            + (l.scheduled_at ? `<div class="tc-nm-pop-row"><span>Jadwal</span><strong>${esc(l.scheduled_at)}</strong></div>` : '')
                                            + (l.address ? `<div class="tc-nm-pop-row"><span>Alamat</span><span>${esc(l.address)}</span></div>` : '')
                                            + `<div class="tc-nm-pop-actions">`
                                            + `<a class="tc-nm-pop-link is-primary" href="${esc(l.manage_url)}">Kelola</a>`
                                            + (l.phone ? `<a class="tc-nm-pop-link is-wa" href="https://wa.me/${esc(l.phone)}" target="_blank" rel="noopener">WA</a>` : '')
                                            + `<a class="tc-nm-pop-link" href="https://maps.google.com/?q=${l.lat},${l.lng}" target="_blank" rel="noopener">Maps</a>`
                                            + `</div></div>`
                                        ).addTo(leadGroup);

                                    bounds.push([l.lat, l.lng]);
                                    visibleLead++;
                                });
                            }

                            const counter = document.getElementById('nmMatchCounter');
                            if (counter) {
                                counter.textContent = `Tampil: ${visibleOdp} ODP, ${visibleCust} pelanggan, ${visibleLead} lead`;
                            }

                            if (fitAfter && bounds.length > 0) {
                                if (bounds.length === 1) {
                                    map.setView(bounds[0], 17);
                                } else {
                                    map.fitBounds(bounds, { padding: [36, 36] });
                                }
                            }
                        }

                        render(true);

                        // Event bindings
                        const searchEl = document.getElementById('nmSearch');
                        const areaEl = document.getElementById('nmAreaFilter');
                        const linesBtn = document.getElementById('nmToggleLines');
                        const satBtn = document.getElementById('nmToggleSatellite');
                        const resetBtn = document.getElementById('nmResetZoom');
                        const statusBtns = document.querySelectorAll('[data-nm-status]');

                        if (searchEl) {
                            searchEl.addEventListener('input', () => {
                                state.search = searchEl.value;
                                render(state.search.trim().length >= 2);
                            });
                        }
                        if (areaEl) {
                            areaEl.addEventListener('change', () => {
                                state.areaId = areaEl.value;
                                render(true);
                            });
                        }
                        if (linesBtn) {
                            linesBtn.addEventListener('click', () => {
                                state.showLines = !state.showLines;
                                linesBtn.classList.toggle('is-on', state.showLines);
                                linesBtn.setAttribute('aria-pressed', String(state.showLines));
                                render(false);
                            });
                        }
                        const satHint = document.getElementById('nmSatHint');
                        if (satBtn) {
                            satBtn.addEventListener('click', () => {
                                state.satellite = !state.satellite;
                                satBtn.classList.toggle('is-on', state.satellite);
                                satBtn.setAttribute('aria-pressed', String(state.satellite));
                                if (state.satellite) {
                                    map.removeLayer(streetLayer);
                                    satLayer.addTo(map);
                                    if (satHint && satMaxNativeZoom < 19) satHint.hidden = false;
                                } else {
                                    map.removeLayer(satLayer);
                                    streetLayer.addTo(map);
                                    if (satHint) satHint.hidden = true;
                                }
                            });
                        }
                        if (resetBtn) {
                            resetBtn.addEventListener('click', () => render(true));
                        }
                        statusBtns.forEach((btn) => {
                            btn.addEventListener('click', () => {
                                state.status = btn.dataset.nmStatus || 'all';
                                statusBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                                render(false);
                            });
                        });

                        // Global helper & delegated listener for "Fokus" button on ODP summary rows/cards
                        window.tcFocusOdp = function (odpId, lat, lng) {
                            map.setView([lat, lng], 18, { animate: true });
                            const marker = odpById[odpId];
                            if (marker) {
                                setTimeout(() => marker.openPopup(), 250);
                            }
                            document.getElementById('tc-network-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        };

                        document.addEventListener('click', (e) => {
                            const btn = e.target.closest?.('[data-focus-odp]');
                            if (!btn) return;
                            const id = Number(btn.dataset.focusOdp);
                            const lat = Number(btn.dataset.lat);
                            const lng = Number(btn.dataset.lng);
                            if (Number.isFinite(id) && Number.isFinite(lat) && Number.isFinite(lng)) {
                                window.tcFocusOdp(id, lat, lng);
                            }
                        });

                        // Mode Ambil Koordinat (klik peta untuk mendapatkan Lat, Lng)
                        const mapEl = document.getElementById('tc-network-map');
                        const pickBtn = document.getElementById('nmPickCoord');
                        const pickerBar = document.getElementById('nmPickerBar');
                        const pickerStatus = document.getElementById('nmPickerStatus');
                        const pickerValue = document.getElementById('nmPickerValue');
                        const pickerHover = document.getElementById('nmPickerHover');
                        const pickerActions = document.getElementById('nmPickerActions');
                        const copyBothBtn = document.getElementById('nmCopyBoth');
                        const copyLatBtn = document.getElementById('nmCopyLat');
                        const copyLngBtn = document.getElementById('nmCopyLng');
                        const openGmapsLink = document.getElementById('nmOpenGmaps');
                        const clearPinBtn = document.getElementById('nmClearPin');

                        let pickMode = false;
                        let pickMarker = null;
                        let pickedLat = null;
                        let pickedLng = null;

                        function copyWithFallback(text, btn, doneLabel) {
                            const orig = btn ? btn.textContent : '';
                            const markDone = () => {
                                if (!btn) return;
                                btn.textContent = doneLabel;
                                setTimeout(() => { btn.textContent = orig; }, 1600);
                            };
                            if (navigator.clipboard && window.isSecureContext) {
                                navigator.clipboard.writeText(text).then(markDone).catch(() => fallbackCopy(text, markDone));
                            } else {
                                fallbackCopy(text, markDone);
                            }
                        }

                        function fallbackCopy(text, cb) {
                            const ta = document.createElement('textarea');
                            ta.value = text;
                            ta.setAttribute('readonly', '');
                            ta.style.position = 'fixed';
                            ta.style.opacity = '0';
                            document.body.appendChild(ta);
                            ta.select();
                            try { document.execCommand('copy'); } catch (e) {}
                            document.body.removeChild(ta);
                            if (cb) cb();
                        }

                        function setPickedCoord(lat, lng) {
                            pickedLat = Number(lat).toFixed(6);
                            pickedLng = Number(lng).toFixed(6);
                            const pair = `${pickedLat}, ${pickedLng}`;

                            const pinIcon = L.divIcon({
                                className: '',
                                html: '<div class="tc-nm-picker-pin"></div>',
                                iconSize: [18, 18],
                                iconAnchor: [9, 18],
                                popupAnchor: [0, -18],
                            });

                            if (pickMarker) {
                                pickMarker.setLatLng([lat, lng]);
                            } else {
                                pickMarker = L.marker([lat, lng], { icon: pinIcon, draggable: true }).addTo(map);
                                pickMarker.on('dragend', () => {
                                    const pos = pickMarker.getLatLng();
                                    setPickedCoord(pos.lat, pos.lng);
                                });
                            }

                            pickMarker.bindPopup(
                                `<div class="tc-nm-pop">`
                                + `<div class="tc-nm-pop-title">Titik Koordinat Dipilih</div>`
                                + `<div class="tc-nm-pop-meta" style="font-family:monospace;font-weight:700;color:#0f172a;">${pair}</div>`
                                + `<div class="tc-nm-pop-row"><span>Latitude</span><span style="font-family:monospace;">${pickedLat}</span></div>`
                                + `<div class="tc-nm-pop-row"><span>Longitude</span><span style="font-family:monospace;">${pickedLng}</span></div>`
                                + `<div style="font-size:11px;color:#64748b;margin-top:4px;">Pin bisa digeser untuk akurasi lebih tepat.</div>`
                                + `<div class="tc-nm-pop-actions">`
                                + `<button type="button" class="tc-nm-pop-link is-primary" onclick="window.tcCopyPickedPair?.(this)">Salin Koordinat</button>`
                                + `<a class="tc-nm-pop-link" href="https://maps.google.com/?q=${pickedLat},${pickedLng}" target="_blank" rel="noopener">Google Maps</a>`
                                + `</div></div>`
                            ).openPopup();

                            if (pickerBar) pickerBar.hidden = false;
                            if (pickerStatus) pickerStatus.textContent = 'Koordinat dipilih:';
                            if (pickerValue) {
                                pickerValue.textContent = pair;
                                pickerValue.hidden = false;
                            }
                            if (pickerHover) pickerHover.textContent = '';
                            if (pickerActions) pickerActions.style.display = 'flex';
                            if (openGmapsLink) openGmapsLink.href = `https://maps.google.com/?q=${pickedLat},${pickedLng}`;
                        }

                        window.tcCopyPickedPair = function (btn) {
                            if (pickedLat === null || pickedLng === null) return;
                            copyWithFallback(`${pickedLat}, ${pickedLng}`, btn, 'Tersalin!');
                        };

                        if (pickBtn) {
                            pickBtn.addEventListener('click', () => {
                                pickMode = !pickMode;
                                pickBtn.classList.toggle('is-on', pickMode);
                                pickBtn.setAttribute('aria-pressed', String(pickMode));
                                if (mapEl) mapEl.classList.toggle('tc-nm-picking', pickMode);
                                if (pickMode) {
                                    if (pickerBar) pickerBar.hidden = false;
                                    if (pickedLat === null && pickerStatus) {
                                        pickerStatus.textContent = 'Mode Ambil Koordinat aktif: klik titik mana saja di peta (atau klik kanan).';
                                    }
                                } else if (pickedLat === null && pickerBar) {
                                    pickerBar.hidden = true;
                                }
                                if (!pickMode && pickerHover) pickerHover.textContent = '';
                            });
                        }

                        map.on('click', (e) => {
                            if (!pickMode) return;
                            setPickedCoord(e.latlng.lat, e.latlng.lng);
                        });

                        // Klik kanan kapan saja juga langsung mengambil koordinat titik tersebut
                        map.on('contextmenu', (e) => {
                            setPickedCoord(e.latlng.lat, e.latlng.lng);
                        });

                        map.on('mousemove', (e) => {
                            if (!pickMode || !pickerHover) return;
                            pickerHover.textContent = `Kursor: ${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)}`;
                        });

                        if (copyBothBtn) {
                            copyBothBtn.addEventListener('click', () => {
                                if (pickedLat === null) return;
                                copyWithFallback(`${pickedLat}, ${pickedLng}`, copyBothBtn, 'Tersalin!');
                            });
                        }
                        if (copyLatBtn) {
                            copyLatBtn.addEventListener('click', () => {
                                if (pickedLat === null) return;
                                copyWithFallback(pickedLat, copyLatBtn, 'Lat Tersalin!');
                            });
                        }
                        if (copyLngBtn) {
                            copyLngBtn.addEventListener('click', () => {
                                if (pickedLng === null) return;
                                copyWithFallback(pickedLng, copyLngBtn, 'Lng Tersalin!');
                            });
                        }
                        if (clearPinBtn) {
                            clearPinBtn.addEventListener('click', () => {
                                if (pickMarker) {
                                    map.removeLayer(pickMarker);
                                    pickMarker = null;
                                }
                                pickedLat = null;
                                pickedLng = null;
                                if (pickerValue) {
                                    pickerValue.textContent = '';
                                    pickerValue.hidden = true;
                                }
                                if (pickerActions) pickerActions.style.display = 'none';
                                if (pickerStatus) {
                                    pickerStatus.textContent = 'Mode Ambil Koordinat aktif: klik titik mana saja di peta (atau klik kanan).';
                                }
                                if (!pickMode && pickerBar) pickerBar.hidden = true;
                            });
                        }
                    })();
                </script>
            @endif
        </x-filament::section>

        {{-- Ringkasan Kapasitas Port ODP (Tabel Desktop + Kartu Mobile) --}}
        <x-filament::section>
            <x-slot name="heading">Ringkasan Kapasitas Port ODP</x-slot>
            <x-slot name="description">Klik tombol Fokus untuk mengarahkan peta langsung ke lokasi ODP tersebut.</x-slot>

            {{-- Desktop Table --}}
            <div class="tc-nm-table-wrap overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2.5 text-left">Kode ODP</th>
                            <th class="px-3 py-2.5 text-left">Nama &amp; Wilayah</th>
                            <th class="px-3 py-2.5 text-left">Utilisasi Port</th>
                            <th class="px-3 py-2.5 text-center">Online / Isolir</th>
                            <th class="px-3 py-2.5 text-right">Sisa</th>
                            <th class="px-3 py-2.5 text-left">Koordinat</th>
                            <th class="px-3 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->odpsSummary as $odp)
                            @php
                                $activeCust = $odp->customers->whereIn('status', [\App\Enums\CustomerStatus::Active, \App\Enums\CustomerStatus::Isolated]);
                                $used = $activeCust->count();
                                $total = max(0, (int) $odp->total_ports);
                                $avail = max(0, $total - $used);
                                $pct = $total > 0 ? (int) min(100, round(($used / $total) * 100)) : 0;
                                $barColor = $avail === 0 ? '#dc2626' : ($pct >= 80 ? '#f59e0b' : '#0284c7');
                                $onlineCnt = $activeCust->where('is_online', true)->count();
                                $isoCnt = $activeCust->where('status', \App\Enums\CustomerStatus::Isolated)->count();
                            @endphp
                            <tr>
                                <td class="px-3 py-2.5 font-mono text-xs font-semibold">{{ $odp->code }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="font-medium">{{ $odp->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $odp->area?->name ?? '-' }}</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="tc-nm-port-bar"><span @style(["width: {$pct}%", "background: {$barColor}"])></span></span>
                                        <span class="text-xs font-semibold">{{ $used }}/{{ $total }} ({{ $pct }}%)</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-center text-xs">
                                    <span style="color:#16a34a;font-weight:600;">{{ $onlineCnt }} on</span>
                                    &middot;
                                    <span @style(['color: '.($isoCnt > 0 ? '#dc2626' : '#64748b'), 'font-weight: 600'])>{{ $isoCnt }} isolir</span>
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <x-filament::badge :color="$avail === 0 ? 'danger' : ($pct >= 80 ? 'warning' : 'success')">
                                        {{ $avail }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-xs text-gray-500">
                                    {{ $odp->latitude && $odp->longitude ? "{$odp->latitude}, {$odp->longitude}" : '-' }}
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    @if ($odp->latitude && $odp->longitude)
                                        <button type="button" class="tc-nm-btn" data-focus-odp="{{ $odp->id }}" data-lat="{{ (float) $odp->latitude }}" data-lng="{{ (float) $odp->longitude }}">
                                            Fokus
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">Belum ada data ODP.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards (tanpa geser samping) --}}
            <div class="tc-nm-odp-grid">
                @forelse ($this->odpsSummary as $odp)
                    @php
                        $activeCust = $odp->customers->whereIn('status', [\App\Enums\CustomerStatus::Active, \App\Enums\CustomerStatus::Isolated]);
                        $used = $activeCust->count();
                        $total = max(0, (int) $odp->total_ports);
                        $avail = max(0, $total - $used);
                        $pct = $total > 0 ? (int) min(100, round(($used / $total) * 100)) : 0;
                        $barColor = $avail === 0 ? '#dc2626' : ($pct >= 80 ? '#f59e0b' : '#0284c7');
                        $onlineCnt = $activeCust->where('is_online', true)->count();
                        $isoCnt = $activeCust->where('status', \App\Enums\CustomerStatus::Isolated)->count();
                    @endphp
                    <div class="tc-nm-odp-card">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-mono text-xs font-bold">{{ $odp->code }}</div>
                                <div class="text-sm font-semibold">{{ $odp->name }}</div>
                                <div class="text-xs text-gray-500">{{ $odp->area?->name ?? '-' }}</div>
                            </div>
                            <x-filament::badge :color="$avail === 0 ? 'danger' : ($pct >= 80 ? 'warning' : 'success')">
                                Sisa {{ $avail }}
                            </x-filament::badge>
                        </div>
                        <div class="tc-nm-kpi-bar"><span @style(["width: {$pct}%", "background: {$barColor}"])></span></div>
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <span>Port {{ $used }}/{{ $total }} ({{ $pct }}%)</span>
                            <span><strong style="color:#16a34a;">{{ $onlineCnt }}</strong> online &middot; <strong @style(['color: '.($isoCnt > 0 ? '#dc2626' : '#64748b')])>{{ $isoCnt }}</strong> isolir</span>
                        </div>
                        @if ($odp->latitude && $odp->longitude)
                            <div class="flex items-center justify-between gap-2 pt-1">
                                <span class="font-mono text-xs text-gray-500">{{ $odp->latitude }}, {{ $odp->longitude }}</span>
                                <button type="button" class="tc-nm-btn" data-focus-odp="{{ $odp->id }}" data-lat="{{ (float) $odp->latitude }}" data-lng="{{ (float) $odp->longitude }}">
                                    Fokus Peta
                                </button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-gray-500">Belum ada data ODP.</div>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
