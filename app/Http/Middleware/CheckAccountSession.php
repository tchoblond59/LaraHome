<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class CheckAccountSession
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        // Existing sessions predate account suspension and start at version zero.
        if ($user && (int) $user->session_version !== $request->session()->get('account_version', 0)) {
            auth('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
