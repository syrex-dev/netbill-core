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
        // Hanya aktif pada environment lokal (ditolak keras di produksi/staging/testing)
        abort_unless(app()->environment('local'), 403);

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
