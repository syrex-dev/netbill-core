<?php

namespace App\Http\Responses;

use App\Enums\UserRole;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $user = $request->user();

        if ($user && ! $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])) {
            if ($user->hasAnyRole([UserRole::Collector->value, UserRole::Technician->value])) {
                return redirect()->to(route('field.pwa'));
            }
        }

        return redirect()->intended('/admin');
    }
}
