@if (! $record)
    <div style="display: flex; flex-direction: column; gap: 0.7rem; font-size: 0.81rem; color: var(--tc-text-muted, #475569); line-height: 1.5;">
        <div style="padding: 0.85rem; border-radius: 10px; background: var(--tc-bg-muted, #f8fafc); border: 1px dashed var(--tc-border-strong, #cbd5e1);">
            <strong style="display: block; color: var(--tc-text, #0f172a); margin-bottom: 0.25rem;">Panduan Pengisian</strong>
            <ul style="margin: 0; padding-left: 1.1rem; display: flex; flex-direction: column; gap: 0.25rem;">
                <li>Gunakan nama perumahan, cluster, atau kampung yang mudah dikenali teknisi &amp; kolektor.</li>
                <li>Isi <strong>RT/RW</strong> dan kode <strong>ODP utama</strong> agar pemetaan gangguan massal lebih akurat.</li>
                <li>Tugaskan satu atau lebih <strong>Kolektor Wilayah</strong> agar data penagihan terbagi otomatis di aplikasi lapangan.</li>
            </ul>
        </div>
        <div style="font-size: 0.76rem; color: var(--tc-text-soft, #64748b);">
            Setelah wilayah disimpan, ringkasan jumlah pelanggan, tunggakan, dan daftar ODP akan muncul di panel ini.
        </div>
    </div>
@else
    @php
        $customers = $record->customers()
            ->with(['package', 'invoices' => fn ($q) => $q->whereIn('status', [\App\Enums\InvoiceStatus::Unpaid->value, \App\Enums\InvoiceStatus::Partial->value])])
            ->orderByDesc('id')
            ->get();

        $activeCount = $customers->filter(fn ($c) => $c->status === \App\Enums\CustomerStatus::Active)->count();
        $isolatedCount = $customers->filter(fn ($c) => $c->status === \App\Enums\CustomerStatus::Isolated)->count();
        $stoppedCount = $customers->filter(fn ($c) => $c->status === \App\Enums\CustomerStatus::Stopped)->count();
        $totalArrears = (int) $customers->sum(fn ($c) => (int) $c->invoices->sum(fn ($i) => $i->remaining_amount));

        $odps = $record->odps()->withCount('customers')->orderBy('code')->get();
        $collectors = $record->collectors()->orderBy('name')->get();
        $recentCustomers = $customers->take(5);
        $arrearsBorder = $totalArrears > 0 ? 'var(--tc-warning-border, #fcd34d)' : 'var(--tc-success-border, #86efac)';
        $arrearsBg = $totalArrears > 0 ? 'var(--tc-warning-bg, #fffbeb)' : 'var(--tc-success-bg, #f0fdf4)';
        $arrearsText = $totalArrears > 0 ? 'var(--tc-warning-text, #92400e)' : 'var(--tc-success-text, #166534)';
    @endphp

    <div style="display: flex; flex-direction: column; gap: 0.9rem;">
        {{-- Identitas Singkat --}}
        <div style="padding: 0.78rem 0.9rem; border-radius: 12px; background: var(--tc-bg-muted, #f8fafc); border: 1px solid var(--tc-border, #e2e8f0);">
            <div style="font-size: 0.95rem; font-weight: 700; color: var(--tc-text, #0f172a);">{{ $record->name }}</div>
            <div style="margin-top: 0.18rem; font-size: 0.75rem; color: var(--tc-text-soft, #64748b); display: flex; flex-wrap: wrap; gap: 0.35rem; align-items: center;">
                @if ($record->rt || $record->rw)
                    <span>RT {{ $record->rt ?: '-' }} / RW {{ $record->rw ?: '-' }}</span>
                @endif
                @if ($record->odp)
                    <code style="padding: 0.08rem 0.4rem; border-radius: 6px; background: var(--tc-bg, #fff); border: 1px solid var(--tc-border, #e2e8f0); font-size: 0.7rem;">{{ $record->odp }}</code>
                @endif
            </div>
            <div style="margin-top: 0.45rem; display: flex; flex-wrap: wrap; gap: 0.3rem;">
                @forelse ($collectors as $col)
                    <span style="font-size: 0.7rem; font-weight: 600; padding: 0.16rem 0.5rem; border-radius: 999px; background: var(--tc-primary-bg, #f0f9ff); color: var(--tc-primary-text, #0c4a6e); border: 1px solid var(--tc-primary-border, #7dd3fc);">
                        {{ $col->name }}
                    </span>
                @empty
                    <span style="font-size: 0.72rem; color: var(--tc-text-soft, #64748b); font-style: italic;">Belum ada kolektor ditugaskan</span>
                @endforelse
            </div>
        </div>

        {{-- Grid 2x2 KPI Pelanggan & ODP --}}
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.55rem;">
            <div style="padding: 0.65rem 0.75rem; border-radius: 10px; border: 1px solid var(--tc-border, #e2e8f0); background: var(--tc-bg-muted, #f8fafc);">
                <div style="font-size: 0.68rem; font-weight: 600; color: var(--tc-text-soft, #64748b);">Pelanggan Aktif</div>
                <div style="font-size: 1.25rem; font-weight: 800; color: #16a34a; font-variant-numeric: tabular-nums;">{{ $activeCount }}</div>
            </div>
            <div style="padding: 0.65rem 0.75rem; border-radius: 10px; border: 1px solid var(--tc-border, #e2e8f0); background: var(--tc-bg-muted, #f8fafc);">
                <div style="font-size: 0.68rem; font-weight: 600; color: var(--tc-text-soft, #64748b);">Terisolir</div>
                <div style="font-size: 1.25rem; font-weight: 800; color: #d97706; font-variant-numeric: tabular-nums;">{{ $isolatedCount }}</div>
            </div>
            <div style="padding: 0.65rem 0.75rem; border-radius: 10px; border: 1px solid var(--tc-border, #e2e8f0); background: var(--tc-bg-muted, #f8fafc);">
                <div style="font-size: 0.68rem; font-weight: 600; color: var(--tc-text-soft, #64748b);">Berhenti</div>
                <div style="font-size: 1.25rem; font-weight: 800; color: var(--tc-text-muted, #475569); font-variant-numeric: tabular-nums;">{{ $stoppedCount }}</div>
            </div>
            <div style="padding: 0.65rem 0.75rem; border-radius: 10px; border: 1px solid var(--tc-border, #e2e8f0); background: var(--tc-bg-muted, #f8fafc);">
                <div style="font-size: 0.68rem; font-weight: 600; color: var(--tc-text-soft, #64748b);">Titik ODP</div>
                <div style="font-size: 1.25rem; font-weight: 800; color: #0284c7; font-variant-numeric: tabular-nums;">{{ $odps->count() }}</div>
            </div>
        </div>

        {{-- Total Tunggakan Wilayah --}}
        <div @style([
            'padding: 0.75rem 0.9rem',
            'border-radius: 12px',
            "border: 1px solid {$arrearsBorder}",
            "background: {$arrearsBg}",
        ])>
            <div @style([
                'font-size: 0.68rem',
                'font-weight: 700',
                'text-transform: uppercase',
                'letter-spacing: 0.03em',
                "color: {$arrearsText}",
            ])>
                Total Tunggakan Wilayah
            </div>
            <div @style([
                'margin-top: 0.15rem',
                'font-size: 1.25rem',
                'font-weight: 800',
                'font-variant-numeric: tabular-nums',
                "color: {$arrearsText}",
            ])>
                {{ \App\Support\Money::formatRupiah($totalArrears) }}
            </div>
        </div>

        {{-- Daftar ODP Terdaftar --}}
        @if ($odps->isNotEmpty())
            <div style="display: flex; flex-direction: column; gap: 0.4rem; padding-top: 0.25rem; border-top: 1px solid var(--tc-border, #e2e8f0);">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--tc-text-soft, #64748b);">
                    ODP di Wilayah Ini
                </div>
                @foreach ($odps as $odp)
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.78rem; padding: 0.4rem 0.55rem; border-radius: 8px; background: var(--tc-bg-muted, #f8fafc); border: 1px solid var(--tc-border, #e2e8f0);">
                        <div style="min-width: 0; flex: 1;">
                            <strong style="color: var(--tc-text, #0f172a);">{{ $odp->code }}</strong>
                            <span style="color: var(--tc-text-soft, #64748b);"> · {{ $odp->name }}</span>
                        </div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: var(--tc-text-muted, #475569); white-space: nowrap;">
                            {{ $odp->customers_count }}/{{ $odp->capacity }} port
                        </span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 5 Pelanggan Terbaru --}}
        <div style="display: flex; flex-direction: column; gap: 0.4rem; padding-top: 0.25rem; border-top: 1px solid var(--tc-border, #e2e8f0);">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--tc-text-soft, #64748b);">
                Pelanggan Terbaru ({{ $customers->count() }} total)
            </div>
            @forelse ($recentCustomers as $cust)
                <a
                    href="{{ \App\Filament\Resources\CustomerResource::getUrl('view', ['record' => $cust->id]) }}"
                    style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; text-decoration: none; font-size: 0.78rem; padding: 0.42rem 0.58rem; border-radius: 8px; background: var(--tc-bg-muted, #f8fafc); border: 1px solid var(--tc-border, #e2e8f0);"
                >
                    <div style="min-width: 0; flex: 1;">
                        <div style="font-weight: 600; color: var(--tc-text, #0f172a); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $cust->name }}</div>
                        <div style="font-size: 0.69rem; color: var(--tc-text-soft, #64748b);">{{ $cust->code }} · {{ $cust->package?->name ?? '-' }}</div>
                    </div>
                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.14rem 0.48rem; border-radius: 999px; white-space: nowrap; background: var(--tc-bg, #fff); border: 1px solid var(--tc-border, #e2e8f0); color: var(--tc-text-muted, #475569);">
                        {{ $cust->status->label() }}
                    </span>
                </a>
            @empty
                <div style="font-size: 0.77rem; color: var(--tc-text-soft, #64748b); font-style: italic;">Belum ada pelanggan di wilayah ini.</div>
            @endforelse
        </div>
    </div>
@endif
