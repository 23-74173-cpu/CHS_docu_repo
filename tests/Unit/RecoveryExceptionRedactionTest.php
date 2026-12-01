<?php

namespace Tests\Unit;

use App\Support\RecoveryDiagnostics;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Vendor-autoload only: synthetic requests and framework handler, never an Application. */
final class RecoveryExceptionRedactionTest extends TestCase
{
    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);
        parent::tearDown();
    }

    public function test_bootstrap_blocks_reporting_before_exception_owned_report_methods(): void
    {
        $source = file_get_contents(__DIR__.'/../../bootstrap/app.php');
        self::assertStringContainsString('$exceptions->dontReportWhen(', $source);
        $request = Request::create('/reset-password/synthetic-path-proof?token=synthetic-query-proof', 'POST', [
            'token' => 'synthetic-body-proof',
            'password' => 'synthetic-password-proof',
        ]);
        $handler = $this->handler($request);
        $exception = new class('synthetic-path-proof') extends RuntimeException
        {
            public bool $reported = false;

            public function report(): void
            {
                $this->reported = true;
            }

            public function context(): array
            {
                throw new RuntimeException('Raw exception context must not run.');
            }
        };
        $handler->report($exception);
        self::assertFalse($exception->reported);
        self::assertFalse($handler->shouldReport($exception));
        self::assertSame('synthetic-body-proof', $request->input('token'));
        self::assertSame('synthetic-query-proof', $request->query('token'));
        self::assertSame('reset-password/synthetic-path-proof', $request->path());
    }

    public function test_sensitive_process_is_allowlisted_before_route_matching_without_mutating_request(): void
    {
        self::assertTrue(class_exists(RecoveryDiagnostics::class));
        foreach (['/reset-password/synthetic-path-proof', '/reset-password/a%2Fb/extra', '/reset-password', '/forgot-password'] as $path) {
            $request = Request::create($path.'?token=synthetic-query-proof', 'POST', ['token' => 'synthetic-body-proof']);
            self::assertTrue(RecoveryDiagnostics::sensitive($request));
            self::assertContains(RecoveryDiagnostics::process($request), ['POST reset-password/[REDACTED]', 'POST forgot-password']);
            self::assertSame('synthetic-body-proof', $request->input('token'));
        }
        self::assertFalse(RecoveryDiagnostics::sensitive(Request::create('/member/profile')));
        self::assertFalse(RecoveryDiagnostics::sensitive(Request::create('/reset-password-other')));
    }

    public function test_recovery_json_errors_hide_messages_traces_urls_and_inputs_even_in_debug_mode(): void
    {
        $request = Request::create('/reset-password/synthetic-path-proof?token=synthetic-query-proof', 'POST', [
            'token' => 'synthetic-body-proof', 'password' => 'synthetic-password-proof',
        ], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'HTTP 500 [Website]: Recovery request failed.',
            self::callback(function (array $context): bool {
                self::assertSame(['ref', 'section', 'process'], array_keys($context));
                self::assertSame('POST reset-password/[REDACTED]', $context['process']);

                return true;
            }),
        );
        $handler = $this->handler($request, $logger);
        $response = $handler->render($request, new RuntimeException('synthetic-path-proof synthetic-query-proof synthetic-body-proof synthetic-password-proof'));
        self::assertSame(500, $response->getStatusCode());
        $data = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('POST reset-password/[REDACTED]', $data['process'] ?? null);
        foreach (['synthetic-path-proof', 'synthetic-query-proof', 'synthetic-body-proof', 'synthetic-password-proof', 'trace', 'exception'] as $secret) {
            self::assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_html_error_view_data_has_no_token_urls_and_does_not_store_an_intended_path(): void
    {
        foreach ([419, 429, 503] as $status) {
            $request = Request::create('/reset-password/synthetic-path-proof?token=synthetic-query-proof');
            $handler = $this->handler($request);
            $response = $handler->render($request, new HttpException($status, 'synthetic-path-proof'));
            $data = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($status, $response->getStatusCode());
            self::assertSame('GET reset-password/[REDACTED]', $data['process']);
            self::assertSame($status === 419 ? '/login' : '/forgot-password', $data['primaryUrl']);
            self::assertFalse($data['intendedPreserved']);
            self::assertStringNotContainsString('synthetic-', $response->getContent());
        }
    }

    public function test_recovery_error_metadata_never_reuses_the_sensitive_reload_url_or_intended_path(): void
    {
        $source = file_get_contents(__DIR__.'/../../bootstrap/app.php');
        self::assertStringContainsString('RecoveryDiagnostics::process($request)', $source);
        self::assertStringContainsString('! $sensitiveRecovery && $code === 419', $source);
        self::assertStringContainsString("\$sensitiveRecovery ? '/forgot-password' :", $source);
        self::assertStringContainsString('$sensitiveRecovery ? [] : [\'exception\' => $e]', $source);
    }

    public function test_non_recovery_reporting_is_not_suppressed(): void
    {
        $handler = $this->handler(Request::create('/member/profile'));
        self::assertTrue($handler->shouldReport(new RuntimeException('Ordinary failure')));
        self::assertFalse($handler->shouldReport(new HttpException(404)));
    }

    private function handler(Request $request, ?LoggerInterface $logger = null): Handler
    {
        $container = new Container;
        Container::setInstance($container);
        $container->instance('request', $request);
        $container->instance('config', new Repository(['app' => ['debug' => true]]));
        $container->instance('log', $logger ?? $this->createStub(LoggerInterface::class));
        Facade::setFacadeApplication($container);
        $factory = $this->createMock(ResponseFactory::class);
        $factory->method('json')->willReturnCallback(fn ($data, $status, $headers) => new JsonResponse($data, $status, $headers));
        $factory->method('view')->willReturnCallback(fn ($view, $data, $status, $headers) => new Response(json_encode($data, JSON_THROW_ON_ERROR), $status, $headers));
        $container->instance(ResponseFactory::class, $factory);
        $handler = new Handler($container);

        // Execute only bootstrap's exception-registration closure, never bootstrap/app.php.
        $source = file_get_contents(__DIR__.'/../../bootstrap/app.php');
        preg_match_all('/^use [^;]+;/m', $source, $imports);
        $start = strpos($source, 'function (Exceptions $exceptions): void {');
        $end = strpos($source, '})->create();', $start);
        $configure = eval(implode("\n", $imports[0]).' return '.substr($source, $start, $end - $start + 1).';');
        $configure(new Exceptions($handler));

        return $handler;
    }
}
