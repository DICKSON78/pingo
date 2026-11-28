<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoCacheForAuthenticatedResponses
{
    /**
     * Prevent browsers from keeping private pages in history or disk cache.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() !== null || $request->routeIs('login', 'register', 'logout')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Wed, 01 Jan 1970 00:00:00 GMT');
        }

        return $response;
    }
}
