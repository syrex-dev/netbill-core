<x-filament-widgets::widget>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.75rem;">
        @forelse ($rows as $row)
            <div style="background: var(--tc-bg, #fff); border: 1px solid var(--tc-border, #e2e8f0); border-radius: 12px; padding: 0.9rem 1rem; display: flex; flex-direction: column; gap: 0.55rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <strong style="font-size: 0.92rem; color: var(--tc-text, #0f172a);">{{ $row['user']->name }}</strong>
                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.18rem 0.55rem; border-radius: 999px; {{ $row['cash_on_hand'] > 0 ? 'background: var(--tc-warning-bg, #fffbeb); color: var(--tc-warning-text, #92400e);' : 'background: var(--tc-success-bg, #f0fdf4); color: var(--tc-success-text, #166534);' }}">
                        {{ $row['cash_on_hand'] > 0 ? 'Ada Kas Belum Disetor' : 'Lunas' }}
                    </span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem; font-size: 0.78rem;">
                    <div>
                        <div style="color: var(--tc-text-soft, #64748b); font-size: 0.68rem;">Belum Disetor</div>
                        <div style="font-weight: 800; font-size: 0.95rem; color: {{ $row['cash_on_hand'] > 0 ? '#d97706' : '#16a34a' }};">
                            {{ \App\Support\Money::formatRupiah($row['cash_on_hand']) }}
                        </div>
                    </div>
                    <div>
                        <div style="color: var(--tc-text-soft, #64748b); font-size: 0.68rem;">Menunggu Verifikasi</div>
                        <div style="font-weight: 700; font-size: 0.9rem; color: var(--tc-text, #0f172a);">
                            {{ \App\Support\Money::formatRupiah($row['total_pending']) }}
                        </div>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding-top: 0.45rem; border-top: 1px solid var(--tc-border, #e2e8f0); font-size: 0.73rem; color: var(--tc-text-soft, #64748b);">
                    <span>Total diterima: <strong>{{ \App\Support\Money::formatRupiah($row['total_approved']) }}</strong></span>
                    <a
                        href="{{ \App\Filament\Resources\CollectorDepositResource::getUrl('create', ['collector' => $row['user']->id]) }}"
                        style="font-weight: 700; color: #0f766e; text-decoration: none; white-space: nowrap;"
                    >
                        Terima &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div style="grid-column: 1 / -1; background: var(--tc-bg, #fff); border: 1px dashed var(--tc-border-strong, #cbd5e1); border-radius: 12px; padding: 1rem; font-size: 0.84rem; color: var(--tc-text-soft, #64748b);">
                Belum ada akun kolektor aktif.
            </div>
        @endforelse
    </div>
</x-filament-widgets::widget>
