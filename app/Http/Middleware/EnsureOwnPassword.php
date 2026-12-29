<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnPassword
{
    /**
     * Clients who log in with the password we emailed choose their own before anything else.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sentAt = $request->user()?->temporary_password_at;

        if (! $sentAt) {
            return $next($request);
        }

        if ($sentAt->lt(now()->subDays(User::TEMPORARY_PASSWORD_DAYS))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('password.request')
                ->with('status', 'The password we emailed you is too old. Enter your email below to choose a new one.');
        }

        return $request->routeIs('password.choose', 'password.choose.store')
            ? $next($request)
            : redirect()->route('password.choose');
    }
}
