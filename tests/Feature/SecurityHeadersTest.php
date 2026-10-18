<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = new User;
        $user->name = 'Hana Member';
        $user->email = 'hana.member@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = 'cfim';
        $user->save();

        return $user;
    }

    public function test_public_response_carries_baseline_security_headers(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        $policy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertNotSame('', $policy);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $policy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);
        $body = (string) $response->getContent();
        preg_match('/script-src \'self\' \'nonce-([^\']+)\'/', $policy, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertStringContainsString('nonce="'.$matches[1].'"', $body);
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_portal_response_carries_baseline_security_headers(): void
    {
        $response = $this->actingAs($this->member())->get('/member/requests');
        $response->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $policy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $policy);
        preg_match('/script-src \'self\' \'nonce-([^\']+)\'/', $policy, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertStringContainsString('nonce="'.$matches[1].'"', (string) $response->getContent());
        $this->assertStringContainsString('data-header-search', (string) $response->getContent());
        $this->assertStringContainsString('data-async-filter', (string) $response->getContent());
    }

    public function test_hsts_is_only_sent_for_production_over_https(): void
    {
        // Non-production: no HSTS even over HTTPS.
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        $this->app->detectEnvironment(fn (): string => 'production');

        // Production but plain HTTP: still no HSTS.
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        // Production over HTTPS: HSTS is present.
        $this->get('https://localhost/')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_response_specific_security_headers_are_preserved(): void
    {
        // Simulates a private file download that sets its own sandboxed CSP and
        // framing policy (App\Services\CommitteeRequestFiles). The global
        // middleware must not clobber those or stack a conflicting policy.
        $middleware = new SecurityHeaders;

        $response = $middleware->handle(
            Request::create('/committee-request-files/1', 'GET'),
            fn (): Response => new Response('file', 200, [
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'self'",
            ]),
        );

        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame(
            "sandbox; default-src 'none'; frame-ancestors 'self'",
            $response->headers->get('Content-Security-Policy'),
        );
        $this->assertNull($response->headers->get('Content-Security-Policy-Report-Only'));

        // Headers the response did not declare are still filled in.
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }
}
