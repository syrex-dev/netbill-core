@if (app()->environment('local') && (bool) config('app.dev_quick_login', false) && in_array(strtolower(request()->getHost()), ['localhost', '127.0.0.1', '::1'], true))
    <div class="tc-auth-dev">
        <div class="tc-auth-dev-label">Quick login (dev lokal)</div>
        <div class="tc-auth-dev-grid">
            @foreach (\App\Enums\UserRole::cases() as $devRole)
                <form method="POST" action="{{ route('dev.quick-login') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ $devRole->value }}">
                    <button type="submit" class="tc-auth-dev-btn">{{ $devRole->label() }}</button>
                </form>
            @endforeach
        </div>
    </div>
@endif

<div class="tc-auth-foot">
    <a href="{{ route('portal.login') }}">Portal Pelanggan</a>
    <a href="{{ route('public.register') }}">Daftar Pasang Baru</a>
</div>
