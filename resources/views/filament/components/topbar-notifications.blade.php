@php
    $u = auth()->user();
    $isStaff = $u && $u->hasAnyRole([\App\Enums\UserRole::Owner->value, \App\Enums\UserRole::Admin->value]);
    $notifItems = [];
    $badgeTotal = 0;

    if ($isStaff) {
        $pendingTransfers = (int) \App\Models\PaymentConfirmation::query()->where('status', 'pending')->count();
        $pendingDeposits = (int) \App\Models\CollectorDeposit::query()
            ->where('status', \App\Enums\CollectorDepositStatus::Pending->value)
            ->count();
        $activeTickets = (int) \App\Models\Ticket::query()
            ->whereIn('status', [\App\Enums\TicketStatus::Open->value, \App\Enums\TicketStatus::InProgress->value])
            ->count();
        $newLeads = (int) \App\Models\InstallationLead::query()->where('status', 'new')->count();
        $pendingPkg = (int) \App\Models\PackageChangeRequest::query()->where('status', 'pending')->count();
        $overdueInv = (int) \App\Models\Invoice::query()
            ->whereIn('status', [\App\Enums\InvoiceStatus::Unpaid->value, \App\Enums\InvoiceStatus::Partial->value])
            ->whereDate('due_date', '<', today())
            ->count();

        $waConnected = \Illuminate\Support\Facades\Cache::remember('dashboard.wa_status', 30, function (): bool {
            try {
                return app(\App\Contracts\WhatsAppGateway::class)->getStatus()['connected'] ?? false;
            } catch (\Throwable) {
                return false;
            }
        });

        $badgeTotal = $pendingTransfers + $pendingDeposits + $activeTickets + $newLeads + $pendingPkg;

        if ($pendingDeposits > 0) {
            $notifItems[] = [
                'title' => "{$pendingDeposits} Setoran Kolektor",
                'sub' => 'Menunggu konfirmasi terima setoran',
                'url' => '/admin/collector-deposits',
                'tone' => 'warn',
                'count' => $pendingDeposits,
            ];
        }
        if ($pendingTransfers > 0) {
            $notifItems[] = [
                'title' => "{$pendingTransfers} Konfirmasi Transfer",
                'sub' => 'Bukti transfer menunggu verifikasi',
                'url' => '/admin/payment-confirmations',
                'tone' => 'warn',
                'count' => $pendingTransfers,
            ];
        }
        if ($activeTickets > 0) {
            $notifItems[] = [
                'title' => "{$activeTickets} Tiket Gangguan Aktif",
                'sub' => 'Perlu tindak lanjut tim teknis',
                'url' => '/admin/tickets',
                'tone' => 'danger',
                'count' => $activeTickets,
            ];
        }
        if ($newLeads > 0) {
            $notifItems[] = [
                'title' => "{$newLeads} Pendaftar Baru",
                'sub' => 'Calon pelanggan menunggu jadwal pasang',
                'url' => '/admin/installation-leads',
                'tone' => 'info',
                'count' => $newLeads,
            ];
        }
        if ($pendingPkg > 0) {
            $notifItems[] = [
                'title' => "{$pendingPkg} Permintaan Ganti Paket",
                'sub' => 'Menunggu persetujuan perubahan paket',
                'url' => '/admin/package-change-requests',
                'tone' => 'info',
                'count' => $pendingPkg,
            ];
        }
        if ($overdueInv > 0) {
            $notifItems[] = [
                'title' => "{$overdueInv} Tagihan Menunggak",
                'sub' => 'Sudah melewati tanggal jatuh tempo',
                'url' => '/admin/invoices',
                'tone' => 'muted',
                'count' => $overdueInv,
            ];
        }
        if (! $waConnected) {
            $notifItems[] = [
                'title' => 'WhatsApp Terputus',
                'sub' => 'Periksa koneksi gateway WA',
                'url' => '/admin/whatsapp-connection',
                'tone' => 'warn',
                'count' => 0,
            ];
        }
    }
@endphp

@if ($isStaff)
    <div
        class="tc-notif-wrap"
        x-data="{ open: false }"
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
    >
        <button
            type="button"
            class="tc-notif-btn"
            x-on:click="open = !open"
            :aria-expanded="open ? 'true' : 'false'"
            aria-label="Notifikasi"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            @if ($badgeTotal > 0)
                <span class="tc-notif-badge">{{ $badgeTotal > 99 ? '99+' : $badgeTotal }}</span>
            @endif
        </button>

        <div class="tc-notif-panel" x-show="open" x-cloak role="dialog" aria-label="Daftar notifikasi">
            <div class="tc-notif-head">
                <span class="tc-notif-title">Notifikasi</span>
                <span class="tc-notif-pill">{{ $badgeTotal > 0 ? "{$badgeTotal} perlu tindakan" : 'Semua beres' }}</span>
            </div>
            <div class="tc-notif-list">
                @forelse ($notifItems as $item)
                    <a href="{{ $item['url'] }}" class="tc-notif-row">
                        <span class="tc-notif-dot is-{{ $item['tone'] }}" aria-hidden="true"></span>
                        <span class="tc-notif-copy">
                            <span class="tc-notif-row-title">{{ $item['title'] }}</span>
                            <span class="tc-notif-row-sub">{{ $item['sub'] }}</span>
                        </span>
                        <span class="tc-notif-arrow" aria-hidden="true">&rsaquo;</span>
                    </a>
                @empty
                    <div class="tc-notif-empty">Tidak ada notifikasi atau antrean tertunda saat ini.</div>
                @endforelse
            </div>
        </div>
    </div>
@endif
