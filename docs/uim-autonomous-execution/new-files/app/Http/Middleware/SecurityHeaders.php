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
 * Content-Security-Policy ships in *report-only* mode first. The policy below
 * mirrors what the app actually loads (self-hosted Vite/static assets, inline
 * theme bootstrapping, Google Fonts) so that flipping it to enforcing later is
 * a deliberate, observed step rather than a guess.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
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

        // Report-only CSP, skipped when a response enforces its own policy.
        if (! $headers->has('Content-Security-Policy')
            && ! $headers->has('Content-Security-Policy-Report-Only')) {
            $headers->set('Content-Security-Policy-Report-Only', $this->contentSecurityPolicy());
        }

        return $response;
    }

    private function setIfAbsent(HeaderBag $headers, string $key, string $value): void
    {
        if (! $headers->has($key)) {
            $headers->set($key, $value);
        }
    }

    private function contentSecurityPolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            "img-src 'self' data: blob:",
            // Inline bootstrapping (sidebar state, page init) is inlined in the
            // Blade shell; revisit with nonces before enforcing.
            "script-src 'self' 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "connect-src 'self'",
            "worker-src 'self' blob:",
        ]);
    }
}
