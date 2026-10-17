<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies baseline security headers to every response.
 *
 * The header set is intentionally conservative: it never overwrites a header
 * a response already set for itself, so the sandboxed CSP /
 * `X-Frame-Options: SAMEORIGIN` on private file downloads
 * (App\Services\CommitteeRequestFiles) stays authoritative for those responses.
 *
 * The nonce is shared with Blade before the response is rendered. Inline
 * compatibility bootstraps use that nonce while executable application code is
 * served from same-origin scripts; this permits an enforcing CSP without a
 * blanket inline-script exception.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = bin2hex(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);
        $headers = $response->headers;

        $this->setIfAbsent($headers, 'X-Content-Type-Options', 'nosniff');
        $this->setIfAbsent($headers, 'X-Frame-Options', 'DENY');
        $this->setIfAbsent($headers, 'Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->setIfAbsent(
            $headers,
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        );

        // HSTS only when this is certainly production traffic that arrived
        // over HTTPS (directly or via a trusted, correctly configured proxy).
        if (app()->environment('production') && $request->isSecure()) {
            $this->setIfAbsent($headers, 'Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Do not replace the sandboxed policy emitted by private file streams.
        if (! $headers->has('Content-Security-Policy')
            && ! $headers->has('Content-Security-Policy-Report-Only')) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        }

        return $response;
    }

    private function setIfAbsent(HeaderBag $headers, string $key, string $value): void
    {
        if (! $headers->has($key)) {
            $headers->set($key, $value);
        }
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            "img-src 'self' data: blob:",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "connect-src 'self'",
            "worker-src 'self' blob:",
        ]);
    }
}
