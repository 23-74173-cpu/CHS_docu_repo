<?php

namespace Tests\Unit;

use App\Enums\SecurityAuditAction;
use App\Http\Middleware\AuditProtectedDenials;
use App\Models\User;
use App\Services\ProtectedActionEvents;
use App\Services\SecurityAudit;
use App\Support\ProtectedRouteActions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class ProtectedDenialTest extends TestCase
{
    private mixed $previous;

    private Container $container;

    protected function setUp(): void
    {
        $this->previous = Facade::getFacadeApplication();
        $this->container = Container::getInstance();
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previous);
        Container::setInstance($this->container);
    }

    private function middleware(bool $sinkWorks = true, bool $expectInsert = true, string $reason = 'policy_denied'): AuditProtectedDenials
    {
        $config = new Repository(['security-audit' => ['origin_uuid' => '019a4567-1234-7123-8123-123456789abc']]);
        $container = new Container;
        $container->instance('config', $config);
        $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en'), $container));
        Container::setInstance($container);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        $builder = $this->createMock(Builder::class);
        if ($expectInsert) {
            $builder->expects($this->once())->method('insert')->willReturnCallback(function ($row) use ($sinkWorks, $reason): bool {
                $this->assertSame($reason, $row['reason_code']);
                $this->assertNull($row['resource_key']);
                $this->assertNull($row['before_state']);
                $this->assertSame('not_attempted', $row['verification']);

                return $sinkWorks;
            });
        } else {
            $builder->expects($this->never())->method('insert');
        }
        $connection = $this->createMock(Connection::class);
        $connection->method('getDriverName')->willReturn('mysql');
        $connection->method('transactionLevel')->willReturn(0);
        // Constructor deliberately never opens a PDO connection; no SQL is executed.
        $connection->method('getPdo')->willReturn(new class extends \PDO
        {
            public function __construct() {}

            public function inTransaction(): bool
            {
                return false;
            }
        });
        $connection->method('transaction')->willReturnCallback(fn ($callback) => $callback());
        $connection->method('table')->willReturn($builder);
        $container->instance('db', new class($connection)
        {
            public function __construct(private Connection $connection) {}

            public function connection(): Connection
            {
                return $this->connection;
            }
        });

        return new AuditProtectedDenials(new ProtectedActionEvents($config), new SecurityAudit($config));
    }

    private function request(string $route = 'admin.members.destroy'): Request
    {
        $request = Request::create('/synthetic/99', 'DELETE');
        $request->setRouteResolver(fn () => (new Route('DELETE', '/synthetic/{member}', []))->name($route));
        $actor = new User;
        $actor->setRawAttributes(['id' => 1, 'role' => 'member']);
        $request->setUserResolver(fn () => $actor);

        return $request;
    }

    public function test_authorization_denial_is_observed_without_target_lookup_or_password(): void
    {
        $middleware = $this->middleware();
        $this->expectException(AuthorizationException::class);
        $middleware->handle($this->request(), fn () => throw new AuthorizationException);
    }

    public function test_audit_outage_never_converts_denial_into_an_admitted_action(): void
    {
        $middleware = $this->middleware(false);
        $this->expectException(ServiceUnavailableHttpException::class);
        $middleware->handle($this->request(), fn () => throw new AuthorizationException);
    }

    public function test_form_request_receipt_prevents_duplicate_observations(): void
    {
        $middleware = $this->middleware(expectInsert: false);
        $this->expectException(AuthorizationException::class);
        $middleware->handle($this->request(), function (Request $request) {
            $clone = FormRequest::createFrom($request);
            $clone->attributes->get('protected.attempt')->failureObserved = true;
            throw new AuthorizationException;
        });
    }

    public function test_deferred_and_non_sensitive_routes_have_no_audit_classification(): void
    {
        foreach (['admin.members.store', 'admin.documents.shares.store', 'admin.images.destroy', 'admin.publish', 'member.logout', 'member.folders.unpin', 'member.documents.placements.destroy', 'member.documents.transitions', null] as $route) {
            $this->assertNull(ProtectedRouteActions::action($route));
        }
        $this->assertSame(SecurityAuditAction::DocumentGrantRevoked, ProtectedRouteActions::action('member.requests.grants', 'revoke'));
    }

    public function test_early_validation_failure_has_no_target_or_error_payload_in_the_ledger(): void
    {
        $middleware = $this->middleware(reason: 'validation_failed');
        $this->expectException(ValidationException::class);
        $middleware->handle($this->request(), fn () => throw ValidationException::withMessages(['name' => 'Synthetic validation error']));
    }

    public function test_deferred_route_denial_never_enters_the_audit_writer(): void
    {
        $middleware = $this->middleware(expectInsert: false);
        $this->expectException(AuthorizationException::class);
        $middleware->handle($this->request('admin.images.destroy'), fn () => throw new AuthorizationException);
    }

    public function test_laravel_pipeline_rendered_validation_redirect_is_still_observed(): void
    {
        $middleware = $this->middleware(reason: 'validation_failed');
        $response = $middleware->handle($this->request(), fn () => (new RedirectResponse('/synthetic'))
            ->withException(ValidationException::withMessages(['name' => 'Synthetic validation failure'])));
        $this->assertSame(302, $response->getStatusCode());
    }
}
