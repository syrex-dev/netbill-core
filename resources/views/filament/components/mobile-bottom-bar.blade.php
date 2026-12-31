@php
    $u = auth()->user();
    $isStaffDesktop = $u && $u->hasAnyRole([\App\Enums\UserRole::Owner->value, \App\Enums\UserRole::Admin->value]);
    $pendingTransferCount = $isStaffDesktop
        ? (int) \App\Models\PaymentConfirmation::query()->where('status', 'pending')->count()
        : 0;
@endphp

@if ($isStaffDesktop)
    <nav class="tc-mobile-admin-bar" aria-label="Navigasi cepat mobile">
        <a href="/admin" @class(['is-active' => request()->is('admin')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Dasbor</span>
        </a>
        <a href="/admin/customers" @class(['is-active' => request()->is('admin/customers*')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            <span>Pelanggan</span>
        </a>
        <a href="/admin/invoices" @class(['is-active' => request()->is('admin/invoices*')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8"/></svg>
            <span>Tagihan</span>
        </a>
        <a href="/admin/payment-confirmations" @class(['is-active' => request()->is('admin/payment-confirmations*')])>
            <span class="tc-mab-icon-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                @if ($pendingTransferCount > 0)
                    <span class="tc-mab-badge">{{ $pendingTransferCount > 99 ? '99+' : $pendingTransferCount }}</span>
                @endif
            </span>
            <span>Transfer</span>
        </a>
        <a href="/admin/reports" @class(['is-active' => request()->is('admin/reports*')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <span>Laporan</span>
        </a>
    </nav>
@endif
