<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

/**
 * Verifies that the proxy trust boundary actually holds: forwarded headers are
 * honoured only from a trusted proxy, so a directly reachable origin cannot
 * spoof X-Forwarded-For to defeat IP throttles or fake HTTPS.
 *
 * `bootstrap/app.php` reads TRUSTED_PROXIES into the same middleware
 * configuration exercised here.
 */
class TrustedProxyTest extends TestCase
{
    private const HEADERS = Request::HEADER_X_FORWARDED_FOR
        | Request::HEADER_X_FORWARDED_HOST
        | Request::HEADER_X_FORWARDED_PORT
        | Request::HEADER_X_FORWARDED_PROTO;

    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    private function throughProxy(string $remoteAddr, array $server): Request
    {
        // Mirror a constrained production configuration: only the edge CIDR is
        // trusted, and only the forwarded headers the platform sets.
        TrustProxies::at(['203.0.113.0/24']);
        TrustProxies::withHeaders(self::HEADERS);

        $request = Request::create('/member/documents/1/download', 'GET', server: array_merge([
            'REMOTE_ADDR' => $remoteAddr,
        ], $server));

        (new TrustProxies)->handle($request, fn (): Response => new Response('ok'));

        return $request;
    }

    public function test_forwarded_headers_are_honoured_from_a_trusted_proxy(): void
    {
        $request = $this->throughProxy('203.0.113.10', [
            'HTTP_X_FORWARDED_FOR' => '198.51.100.7',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'uim.batstate-u.edu.ph',
        ]);

        // Throttle keys are derived from $request->ip() (see
        // ThrottleRequests::resolveRequestSignature), so this is the identity
        // the rate limiter sees.
        $this->assertSame('198.51.100.7', $request->ip());
        // Signed URLs (guest download/receipt) hash the scheme and host, so the
        // request must report the edge-terminated HTTPS and public host.
        $this->assertTrue($request->isSecure());
        $this->assertSame('uim.batstate-u.edu.ph', $request->getHost());
    }

    public function test_forwarded_headers_are_ignored_from_an_untrusted_source(): void
    {
        $request = $this->throughProxy('192.0.2.10', [
            'HTTP_X_FORWARDED_FOR' => '198.51.100.7',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'evil.example.com',
        ]);

        // Spoofed values are discarded: the real socket address, scheme, and
        // host win, so a direct client cannot claim someone else's IP, fake
        // HTTPS, or inject a host that would poison generated signed URLs.
        $this->assertSame('192.0.2.10', $request->ip());
        $this->assertFalse($request->isSecure());
        $this->assertNotSame('evil.example.com', $request->getHost());
    }

    public function test_bootstrap_reads_the_trusted_proxies_configuration(): void
    {
        // Config survives a cached production configuration; the provider
        // applies it after boot (bootstrap/app.php runs before config is loaded).
        $this->assertStringContainsString(
            "'trusted_proxies' => env('TRUSTED_PROXIES')",
            file_get_contents(base_path('config/app.php'))
        );

        $this->assertStringContainsString(
            "config('app.trusted_proxies')",
            file_get_contents(base_path('app/Providers/ProductionConfigurationGuard.php'))
        );
        $this->assertStringContainsString(
            'TrustProxies::at(',
            file_get_contents(base_path('app/Providers/ProductionConfigurationGuard.php'))
        );
    }
}
