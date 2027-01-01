<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(32));
        Vite::useCspNonce($nonce);

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', $request->routeIs('password.reset', 'password.store') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Baseline directives are enforced immediately. Inline styles remain
        // allowed because Bootstrap and existing Blade layouts depend on them.
        $baseline = "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'";
        $policy = "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; script-src-attr 'none'; "
            ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            ."font-src 'self' data: https://fonts.gstatic.com; img-src 'self' data: blob:; "
            ."connect-src 'self'; frame-src 'none'; worker-src 'self'; ".$baseline;

        if (config('security.csp_enforce') && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $policy);
        } else {
            $response->headers->set('Content-Security-Policy', $baseline);
            $response->headers->set('Content-Security-Policy-Report-Only', $policy);
        }

        if (config('app.env') === 'production' && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
