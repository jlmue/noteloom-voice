<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * Keeps the app out of other sites' frames and lets the browser run only the app's own scripts.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'microphone=(self), camera=(), geolocation=()');
        $response->headers->set($this->contentSecurityPolicyHeader(), $this->contentSecurityPolicy());

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Herd and Boost inject their own scripts into local pages, so outside production a breach is only reported.
     */
    private function contentSecurityPolicyHeader(): string
    {
        return app()->isProduction() ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
    }

    private function contentSecurityPolicy(): string
    {
        $viteServer = Vite::isRunningHot() ? $this->viteServerSources() : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-".Vite::cspNonce()."'".$viteServer,
            "style-src 'self' 'unsafe-inline'".$viteServer,
            "img-src 'self' data: blob:",
            "font-src 'self' data:".$viteServer,
            "media-src 'self' blob:",
            "connect-src 'self'".$viteServer,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * The Vite dev server serves scripts, styles and its live-reload socket from its own address.
     */
    private function viteServerSources(): string
    {
        $origin = rtrim(Vite::asset(''), '/');
        $origin = (string) preg_replace('#^(https?://[^/]+).*$#', '$1', $origin);

        return ' '.$origin.' '.preg_replace('#^http#', 'ws', $origin);
    }
}
