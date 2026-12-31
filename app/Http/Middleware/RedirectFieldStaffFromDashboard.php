<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectFieldStaffFromDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $request->isMethod('GET')
            && $request->is('admin')
            && $user
            && ! $user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])
            && $user->hasAnyRole([UserRole::Collector->value, UserRole::Technician->value])
        ) {
            return redirect()->to(route('field.pwa'));
        }

        return $next($request);
    }
}
