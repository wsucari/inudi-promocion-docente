<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InudiSecurityHeaders
{
    public function handle(Request $request,Closure $next):Response
    {
        $response=$next($request);
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('X-Frame-Options','DENY');
        $response->headers->set('Referrer-Policy','no-referrer');
        $response->headers->set('Permissions-Policy','camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cache-Control','private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag','noindex, nofollow');
        // Existing Blade views use inline scripts and styles; migrate to nonces later.
        $response->headers->set('Content-Security-Policy',"default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'");
        if($request->isSecure())$response->headers->set('Strict-Transport-Security','max-age=31536000');
        return $response;
    }
}
