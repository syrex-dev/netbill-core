<x-filament-panels::page>
    <style>
        .fi-page .fi-header { display: none !important; }
        .fi-page-header-main-ctn { gap: 0 !important; row-gap: 0 !important; padding-top: 0 !important; }
        .fi-main { padding-top: 0.75rem !important; }
        .fi-page-content { padding-top: 0 !important; }
    </style>

    <div class="tc-profile-layout">
        {{-- Left Column (Desktop) / Top Card (Mobile): Identity & Account Summary --}}
        <aside class="tc-profile-side">
            <div class="tc-prof-card">
                <div class="tc-prof-head">
                    <span class="tc-prof-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="tc-prof-identity">
                        <div class="tc-prof-name">{{ $profileUser->name }}</div>
                        <div class="tc-prof-email">{{ $profileUser->email }}</div>
                        <span class="tc-prof-role">{{ $roleLabel }}</span>
                    </div>
                </div>

                <div class="tc-prof-facts">
                    <div class="tc-prof-row">
                        <span class="tc-prof-k">Status Akun</span>
                        <span class="tc-prof-v tc-prof-status {{ $profileUser->is_active ? 'is-ok' : 'is-off' }}">
                            {{ $profileUser->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="tc-prof-row">
                        <span class="tc-prof-k">No. WhatsApp</span>
                        <span class="tc-prof-v">{{ $profileUser->phone ?: '-' }}</span>
                    </div>
                    <div class="tc-prof-row">
                        <span class="tc-prof-k">Hak Akses</span>
                        <span class="tc-prof-v">{{ $isOwner ? 'Akses penuh' : "{$permissionCount} izin aktif" }}</span>
                    </div>
                    @if ($assignedAreas !== '')
                        <div class="tc-prof-row">
                            <span class="tc-prof-k">Wilayah Tugas</span>
                            <span class="tc-prof-v">{{ $assignedAreas }}</span>
                        </div>
                    @endif
                    <div class="tc-prof-row">
                        <span class="tc-prof-k">Terdaftar Sejak</span>
                        <span class="tc-prof-v">{{ $joinedAt }}</span>
                    </div>
                </div>
            </div>

            <div class="tc-prof-card" x-data="{
                mode: localStorage.getItem('theme') || 'system',
                setTheme(next) {
                    this.mode = next;
                    localStorage.setItem('theme', next);
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: next }));
                    if (next === 'dark') {
                        document.documentElement.classList.add('dark');
                    } else if (next === 'light') {
                        document.documentElement.classList.remove('dark');
                    } else {
                        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                        document.documentElement.classList.toggle('dark', prefersDark);
                    }
                }
            }">
                <div class="tc-prof-sec-title">Tema Tampilan</div>
                <div class="tc-theme-switch" role="group" aria-label="Pilih tema tampilan">
                    <button type="button" :class="{ 'is-active': mode === 'light' }" x-on:click="setTheme('light')">Terang</button>
                    <button type="button" :class="{ 'is-active': mode === 'dark' }" x-on:click="setTheme('dark')">Gelap</button>
                    <button type="button" :class="{ 'is-active': mode === 'system' }" x-on:click="setTheme('system')">Sistem</button>
                </div>
            </div>

            <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="tc-prof-logout-desktop">
                @csrf
                <button type="submit" class="tc-prof-logout-btn">
                    Keluar dari Akun
                </button>
            </form>
        </aside>

        {{-- Right Column (Desktop) / Main Cards (Mobile): Edit Profile Form --}}
        <div class="tc-profile-main">
            <form wire:submit="save" class="tc-prof-form">
                {{ $this->form }}

                <div class="tc-prof-actions">
                    <x-filament::button type="submit" wire:loading.attr="disabled">
                        Simpan Perubahan
                    </x-filament::button>
                    <x-filament::button tag="a" color="gray" href="/admin">
                        Kembali ke Dasbor
                    </x-filament::button>
                </div>
            </form>

            <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="tc-prof-logout-mobile">
                @csrf
                <button type="submit" class="tc-prof-logout-btn">
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </div>
</x-filament-panels::page>
