<?php

namespace Tests\Unit;

use App\Http\Middleware\BackupWriteGuard;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class BackupWriteGuardTest extends TestCase
{
    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marker = sys_get_temp_dir()
            .'/uim-write-guard-'.bin2hex(random_bytes(12));
    }

    protected function tearDown(): void
    {
        foreach ([$this->marker, $this->marker.'.lock'] as $path) {
            if (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    private function response(string $method, string $path = '/documents'): Response
    {
        return (new BackupWriteGuard($this->marker))->handle(
            Request::create($path, $method),
            fn (): Response => new Response('ALLOWED', 200)
        );
    }

    public function test_inactive_guard_permits_requests(): void
    {
        $this->assertSame(200, $this->response('POST')->getStatusCode());
        $this->assertSame(200, $this->response('DELETE')->getStatusCode());
    }

    public function test_request_holds_shared_admission_lock_until_response_completes(): void
    {
        $guard = new BackupWriteGuard($this->marker);
        $response = $guard->handle(
            Request::create('/documents', 'GET'),
            function (): Response {
                $probe = fopen($this->marker.'.lock', 'c');
                $acquired = flock($probe, LOCK_EX | LOCK_NB);

                if ($acquired) {
                    flock($probe, LOCK_UN);
                }

                fclose($probe);

                $this->assertFalse($acquired, 'The request must retain its shared lock while downstream code runs.');

                return new Response('ALLOWED', 200);
            }
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_unavailable_admission_lock_fails_closed(): void
    {
        file_put_contents($this->marker.'.lock', '');
        unlink($this->marker.'.lock');
        symlink($this->marker.'-missing-target', $this->marker.'.lock');

        $called = false;
        $response = (new BackupWriteGuard($this->marker))->handle(
            Request::create('/documents', 'GET'),
            function () use (&$called): Response {
                $called = true;

                return new Response('ALLOWED', 200);
            }
        );

        $this->assertFalse($called);
        $this->assertSame(503, $response->getStatusCode());
    }

    public function test_active_guard_rejects_http_writes(): void
    {
        file_put_contents($this->marker, 'synthetic-test');

        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $response = $this->response($method);

            $this->assertSame(503, $response->getStatusCode(), $method);
            $this->assertSame('120', $response->headers->get('Retry-After'));
            $this->assertStringContainsString(
                'no-store',
                $response->headers->get('Cache-Control', '')
            );
        }
    }

    public function test_active_guard_covers_api_requests(): void
    {
        file_put_contents($this->marker, 'synthetic-test');

        $this->assertSame(
            503,
            $this->response('POST', '/api/integrations/google-forms/import')
                ->getStatusCode()
        );
    }

    public function test_active_guard_blocks_read_methods_too(): void
    {
        file_put_contents($this->marker, 'synthetic-test');

        foreach (['GET', 'HEAD', 'OPTIONS'] as $method) {
            $this->assertSame(503, $this->response($method)->getStatusCode());
        }
    }

    public function test_symbolic_link_marker_also_blocks_writes(): void
    {
        $this->assertTrue(symlink(
            $this->marker.'-nonexistent',
            $this->marker
        ));

        $this->assertSame(503, $this->response('POST')->getStatusCode());
    }
}
