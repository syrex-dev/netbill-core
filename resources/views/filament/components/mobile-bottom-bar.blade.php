@php
    $u = auth()->user();
    $isStaffDesktop = $u && $u->hasAnyRole([\App\Enums\UserRole::Owner->value, \App\Enums\UserRole::Admin->value]);
    $pendingTransferCount = $isStaffDesktop
        ? (int) \App\Models\PaymentConfirmation::query()->where('status', 'pending')->count()
        : 0;
    $activeTicketCount = $isStaffDesktop
        ? (int) \App\Models\Ticket::query()->whereIn('status', [
            \App\Enums\TicketStatus::Open->value,
            \App\Enums\TicketStatus::InProgress->value,
        ])->count()
        : 0;
@endphp

@if ($isStaffDesktop)
    <nav class="tc-mobile-admin-bar" aria-label="Navigasi cepat mobile">
        <a href="/admin" @class(['is-active' => request()->is('admin')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Dasbor</span>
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
        <a href="/admin/tickets" @class(['is-active' => request()->is('admin/tickets*')])>
            <span class="tc-mab-icon-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                @if ($activeTicketCount > 0)
                    <span class="tc-mab-badge">{{ $activeTicketCount > 99 ? '99+' : $activeTicketCount }}</span>
                @endif
            </span>
            <span>Tiket</span>
        </a>
        <a href="/lapangan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
            <span>Lapangan</span>
        </a>
    </nav>
@endif
