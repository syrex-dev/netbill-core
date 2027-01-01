<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DevQuickLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        // Wajib: APP_ENV=local + flag DEV_QUICK_LOGIN=true + host localhost
        $host = strtolower($request->getHost());
        abort_unless(
            app()->environment('local')
            && (bool) config('app.dev_quick_login', false)
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true),
            403
        );

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:'.implode(',', array_column(UserRole::cases(), 'value'))],
        ]);

        $user = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', $validated['role']))
            ->orderBy('id')
            ->first();

        if (! $user) {
            return redirect()
                ->route('filament.admin.auth.login')
                ->withErrors(['role' => "Tidak ada user aktif untuk peran {$validated['role']}."]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])
            && $user->hasAnyRole([UserRole::Collector->value, UserRole::Technician->value])) {
            return redirect()->to(route('field.pwa'));
        }

        return redirect()->intended('/admin');
    }
}
