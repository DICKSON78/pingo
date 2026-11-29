<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdleSessionTimeout
{
    /**
     * End the dashboard session after a period of inactivity.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');

        if (! $guard->check()) {
            return $next($request);
        }

        $idleMinutes = max(1, (int) config('session.idle_timeout_minutes', 5));
        $idleLimit = $idleMinutes * 60;
        $lastActivity = (int) $request->session()->get('last_activity', 0);
        $now = now()->getTimestamp();

        if ($lastActivity > 0 && $now - $lastActivity > $idleLimit) {
            $guard->user()?->tokens()->delete();
            $guard->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $response = redirect()->guest(route('login'))
                ->with('status', "Your session ended after {$idleMinutes} minutes of inactivity. Please sign in again.");
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Wed, 01 Jan 1970 00:00:00 GMT');

            return $response;
        }

        $request->session()->put('last_activity', $now);

        return $next($request);
    }
}
