<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /** Locking an account takes effect on its next click, not at its next sign-in. */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->is_active) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => 'Please sign in again.'], 401)
            : redirect()->route('admin.login')->withErrors(['email' => 'This account is locked. Ask an administrator for help.']);
    }
}
