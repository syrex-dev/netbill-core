@php
    $collector = $collectorId > 0 ? \App\Models\User::query()->find($collectorId) : null;
    $summary = $collector ? app(\App\Services\Billing\CollectorDepositService::class)->cashSummary($collector) : null;
    $inputAmount = max(0, (int) $inputAmount);
    $afterBalance = $summary ? ($summary['cash_on_hand'] - $inputAmount) : 0;

    $recentCash = $collector
        ? \App\Models\Payment::query()
            ->with('customer')
            ->whereNull('voided_at')
            ->where('method', \App\Enums\PaymentMethod::Cash->value)
            ->where('received_by', $collector->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
        : collect();

    $initials = $collector
        ? (collect(explode(' ', trim($collector->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'KL')
        : 'KL';
@endphp

<div style="display: flex; flex-direction: column; gap: 0.9rem;">
    @if (! $collector || ! $summary)
        <div style="padding: 1.5rem 1rem; border-radius: 12px; border: 1px dashed var(--tc-border-strong, #cbd5e1); background: var(--tc-bg-muted, #f8fafc); text-align: center; color: var(--tc-text-soft, #64748b); font-size: 0.82rem; line-height: 1.45;">
            Pilih <strong>Kolektor</strong> di sebelah kiri untuk melihat posisi kas tunai, estimasi sisa setelah setoran, dan transaksi terakhirnya.
        </div>
    @else
        {{-- Identitas Kolektor --}}
        <div style="display: flex; align-items: center; gap: 0.7rem; padding: 0.75rem; border-radius: 12px; background: var(--tc-bg-muted, #f8fafc); border: 1px solid var(--tc-border, #e2e8f0);">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: #0f172a; color: #fff; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                {{ $initials }}
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="font-weight: 700; font-size: 0.9rem; color: var(--tc-text, #0f172a); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $collector->name }}</div>
                <div style="font-size: 0.73rem; color: var(--tc-text-soft, #64748b);">Ringkasan Kas Tunai</div>
            </div>
        </div>

        {{-- Kartu Sorotan Belum Disetor --}}
        @php
            $dueBorder = $summary['cash_on_hand'] > 0 ? 'var(--tc-warning-border, #fcd34d)' : 'var(--tc-success-border, #86efac)';
            $dueBg = $summary['cash_on_hand'] > 0 ? 'var(--tc-warning-bg, #fffbeb)' : 'var(--tc-success-bg, #f0fdf4)';
            $dueColor = $summary['cash_on_hand'] > 0 ? 'var(--tc-warning-text, #92400e)' : 'var(--tc-success-text, #166534)';
            $afterColor = $afterBalance > 0 ? '#d97706' : ($afterBalance === 0 ? '#16a34a' : '#0284c7');
        @endphp
        <div @style([
            'padding: 0.9rem 1rem',
            'border-radius: 12px',
            "border: 1px solid {$dueBorder}",
            "background: {$dueBg}",
        ])>
            <div @style([
                'font-size: 0.7rem',
                'font-weight: 700',
                'text-transform: uppercase',
                'letter-spacing: 0.03em',
                "color: {$dueColor}",
            ])>
                Belum Disetor Saat Ini
            </div>
            <div @style([
                'margin-top: 0.2rem',
                'font-size: 1.45rem',
                'font-weight: 800',
                'line-height: 1.15',
                'font-variant-numeric: tabular-nums',
                "color: {$dueColor}",
            ])>
                {{ \App\Support\Money::formatRupiah($summary['cash_on_hand']) }}
            </div>
        </div>

        {{-- Rincian Saldo --}}
        <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.81rem;">
            <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                <span style="color: var(--tc-text-soft, #64748b);">Total Tunai Terkumpul</span>
                <strong style="font-variant-numeric: tabular-nums; color: var(--tc-text, #0f172a);">{{ \App\Support\Money::formatRupiah($summary['total_cash_collected']) }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                <span style="color: var(--tc-text-soft, #64748b);">Sudah Diterima Sebelumnya</span>
                <strong style="font-variant-numeric: tabular-nums; color: #16a34a;">{{ \App\Support\Money::formatRupiah($summary['total_approved']) }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                <span style="color: var(--tc-text-soft, #64748b);">Pengajuan Menunggu</span>
                <strong style="font-variant-numeric: tabular-nums; color: var(--tc-text, #0f172a);">{{ \App\Support\Money::formatRupiah($summary['total_pending']) }}</strong>
            </div>
        </div>

        {{-- Simulasi Live Sisa Setelah Setoran Ini --}}
        <div style="padding: 0.8rem 0.9rem; border-radius: 12px; border: 1px solid var(--tc-border, #e2e8f0); background: var(--tc-bg-muted, #f8fafc); display: flex; flex-direction: column; gap: 0.4rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span style="font-size: 0.72rem; font-weight: 700; color: var(--tc-text-soft, #64748b); text-transform: uppercase;">Simulasi Setelah Setoran</span>
                @if ($inputAmount <= 0)
                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.14rem 0.45rem; border-radius: 999px; background: var(--tc-bg-subtle, #f1f5f9); color: var(--tc-text-soft, #64748b);">Isi Nominal</span>
                @elseif ($afterBalance === 0)
                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.14rem 0.45rem; border-radius: 999px; background: var(--tc-success-bg, #f0fdf4); color: var(--tc-success-text, #166534);">Lunas Pas</span>
                @elseif ($afterBalance > 0)
                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.14rem 0.45rem; border-radius: 999px; background: var(--tc-warning-bg, #fffbeb); color: var(--tc-warning-text, #92400e);">Setor Sebagian</span>
                @else
                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.14rem 0.45rem; border-radius: 999px; background: var(--tc-primary-bg, #f0f9ff); color: var(--tc-primary-text, #0c4a6e);">Lebih Setor</span>
                @endif
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.8rem;">
                <span style="color: var(--tc-text-soft, #64748b);">Setoran Ini</span>
                <strong style="font-variant-numeric: tabular-nums;">{{ \App\Support\Money::formatRupiah($inputAmount) }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.84rem; padding-top: 0.35rem; border-top: 1px dashed var(--tc-border-strong, #cbd5e1);">
                <span style="font-weight: 600; color: var(--tc-text, #0f172a);">Sisa Kas di Kolektor</span>
                <strong @style(['font-variant-numeric: tabular-nums', "color: {$afterColor}"])>
                    {{ $afterBalance < 0 ? '+' : '' }}{{ \App\Support\Money::formatRupiah(abs($afterBalance)) }}
                </strong>
            </div>
        </div>

        {{-- 5 Transaksi Tunai Terakhir Kolektor --}}
        <div style="display: flex; flex-direction: column; gap: 0.45rem; padding-top: 0.25rem; border-top: 1px solid var(--tc-border, #e2e8f0);">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--tc-text-soft, #64748b);">
                5 Penerimaan Tunai Terakhir
            </div>
            @forelse ($recentCash as $pay)
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.77rem; padding: 0.42rem 0.55rem; border-radius: 8px; background: var(--tc-bg-muted, #f8fafc); border: 1px solid var(--tc-border, #e2e8f0);">
                    <div style="min-width: 0; flex: 1;">
                        <div style="font-weight: 600; color: var(--tc-text, #0f172a); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $pay->customer?->name ?? '-' }}</div>
                        <div style="font-size: 0.69rem; color: var(--tc-text-soft, #64748b);">{{ $pay->paid_at?->translatedFormat('d M, H:i') }} · {{ $pay->receipt_number }}</div>
                    </div>
                    <strong style="font-variant-numeric: tabular-nums; color: var(--tc-text, #0f172a); white-space: nowrap;">{{ \App\Support\Money::formatRupiah($pay->amount) }}</strong>
                </div>
            @empty
                <div style="font-size: 0.77rem; color: var(--tc-text-soft, #64748b); font-style: italic;">Belum ada penerimaan tunai tercatat.</div>
            @endforelse
        </div>
    @endif
</div>
