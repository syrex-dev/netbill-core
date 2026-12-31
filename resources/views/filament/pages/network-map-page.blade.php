<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Peta Lokasi ODP &amp; Pelanggan</x-slot>
            <x-slot name="description">
                Menampilkan {{ count($this->odpMarkers) }} ODP dan {{ count($this->customerMarkers) }} pelanggan yang memiliki koordinat GPS.
                Link daftar pasang baru publik: <a href="{{ route('public.register') }}" target="_blank" class="font-medium text-primary-600 underline">{{ url('/daftar') }}</a>
            </x-slot>

            @if (empty($this->odpMarkers) && empty($this->customerMarkers))
                <div class="rounded-lg border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500">
                    Belum ada ODP atau pelanggan yang diisi koordinat Latitude &amp; Longitude. Tambahkan koordinat pada menu <strong>ODP &amp; Port</strong> atau <strong>Daftar Pelanggan</strong>.
                </div>
            @else
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
                <div id="tc-network-map" class="h-[460px] w-full rounded-xl border border-gray-200 dark:border-gray-700" wire:ignore></div>
                <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
                <script>
                    (function () {
                        const odps = @json($this->odpMarkers);
                        const customers = @json($this->customerMarkers);
                        const first = odps[0] || customers[0];
                        if (!first || typeof L === 'undefined') return;

                        const map = L.map('tc-network-map').setView([first.lat, first.lng], 15);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; OpenStreetMap'
                        }).addTo(map);

                        const bounds = [];
                        odps.forEach((o) => {
                            bounds.push([o.lat, o.lng]);
                            const color = o.available === 0 ? '#dc2626' : '#0284c7';
                            L.circleMarker([o.lat, o.lng], { radius: 9, color: color, fillColor: color, fillOpacity: 0.85 })
                                .addTo(map)
                                .bindPopup(`<strong>ODP ${o.code}</strong><br>${o.name}<br>Port: ${o.used}/${o.total} (sisa ${o.available})`);
                        });

                        customers.forEach((c) => {
                            bounds.push([c.lat, c.lng]);
                            const color = c.status === 'isolated' ? '#dc2626' : (c.is_online ? '#16a34a' : '#64748b');
                            L.circleMarker([c.lat, c.lng], { radius: 6, color: color, fillColor: color, fillOpacity: 0.85 })
                                .addTo(map)
                                .bindPopup(`<strong>${c.name}</strong> (${c.code})<br>${c.package}<br>Status: ${c.status_label} · ${c.is_online ? 'Online' : 'Offline'}`);
                        });

                        if (bounds.length > 1) {
                            map.fitBounds(bounds, { padding: [30, 30] });
                        }
                    })();
                </script>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Ringkasan Kapasitas Port ODP</x-slot>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-xs dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Kode ODP</th>
                            <th class="px-3 py-2 text-left">Nama</th>
                            <th class="px-3 py-2 text-left">Wilayah</th>
                            <th class="px-3 py-2 text-right">Terpakai</th>
                            <th class="px-3 py-2 text-right">Sisa Port</th>
                            <th class="px-3 py-2 text-left">Koordinat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->odpsSummary as $odp)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs font-medium">{{ $odp->code }}</td>
                                <td class="px-3 py-2">{{ $odp->name }}</td>
                                <td class="px-3 py-2">{{ $odp->area?->name ?? '-' }}</td>
                                <td class="px-3 py-2 text-right">{{ $odp->used_ports }} / {{ $odp->total_ports }}</td>
                                <td class="px-3 py-2 text-right">
                                    <x-filament::badge :color="$odp->available_ports === 0 ? 'danger' : 'success'">
                                        {{ $odp->available_ports }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-3 py-2 font-mono text-xs text-gray-500">
                                    {{ $odp->latitude && $odp->longitude ? "{$odp->latitude}, {$odp->longitude}" : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">Belum ada data ODP.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
