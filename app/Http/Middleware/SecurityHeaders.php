<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Header keamanan untuk semua halaman. Pratinjau lampiran mengatur header sendiri. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'same-origin');
        if (! $h->has('X-Frame-Options')) {
            $h->set('X-Frame-Options', 'DENY');
        }
        if (! $h->has('Content-Security-Policy')) {
            $h->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'");
        }
        $h->remove('X-Powered-By');

        return $response;
    }
}
