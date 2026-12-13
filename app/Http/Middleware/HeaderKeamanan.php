<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Header keamanan dasar untuk semua respons dari aplikasi. */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        $h = $res->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'same-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $h->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        $h->set('Cache-Control', 'no-store, private');
        if ($request->isSecure()) $h->set('Strict-Transport-Security', 'max-age=15552000');
        return $res;
    }
}
