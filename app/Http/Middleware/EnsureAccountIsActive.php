<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a user whose account was made inactive after they signed in (for example a staff
 * member set to Inactive), so deactivation takes effect on their next request. A missing status is
 * left alone here; password and passkey sign-in already require 'active'.
 */
class EnsureAccountIsActive
{
    public const MESSAGE = 'Your Account has been inactive. Please contact administrator';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && filled($user->status) && $user->status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => self::MESSAGE], 401)
                : redirect()->route('login')->withErrors(['email' => self::MESSAGE]);
        }

        return $next($request);
    }
}
