<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LoadAuthorization
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->blocked_at !== null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This account has been blocked.'], 403);
            }

            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been blocked.',
            ]);
        }

        $user?->loadMissing('roles.permissions');

        return $next($request);
    }
}
