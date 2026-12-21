<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNovaStaffAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasActiveNovaProfile()) {
            abort(403, 'Tài khoản chưa được kích hoạt quyền NOVA.');
        }

        // Set only after a NOVA-specific credential/factor has been verified.
        // The current phone-only site login must never satisfy this check.
        if (! $user->hasVerifiedNovaSession()) {
            abort(403, 'Phiên đăng nhập NOVA chưa được xác minh.');
        }

        // Until the person replaces a password someone else chose, the only usable page is their profile.
        if ($user->mustChangeNovaPassword() && ! $request->routeIs('nova.profile')) {
            return redirect()->route('nova.profile');
        }

        return $next($request);
    }
}
