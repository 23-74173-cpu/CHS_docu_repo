<?php

namespace App\Http\Middleware;

use App\Enums\SecurityAuditAction;
use App\Models\User;
use App\Services\ProtectedActionEvents;
use App\Services\SecurityAudit;
use App\Support\ProtectedAttempt;
use App\Support\ProtectedRouteActions;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/** Closed route allowlist only: no global exception logger, target lookup or body capture. */
final class AuditProtectedDenials
{
    public function __construct(private ProtectedActionEvents $events, private SecurityAudit $audit) {}

    public function handle(#[SensitiveParameter] Request $request, Closure $next): Response
    {
        $action = ProtectedRouteActions::action($request->route()?->getName(), $request->request->all()['action'] ?? null);
        if ($action === null) {
            return $next($request);
        }
        $attempt = new ProtectedAttempt;
        $request->attributes->set('protected.attempt', $attempt);
        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $denied = $exception instanceof AuthorizationException || $exception instanceof ValidationException || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 403);
            if ($denied) {
                $this->record($request, $action, $attempt, $exception instanceof ValidationException ? 'validation_failed' : 'policy_denied');
            }
            throw $exception;
        }
        // Laravel's routing Pipeline may render downstream exceptions before
        // returning here, attaching the original exception to the response.
        $renderedException = property_exists($response, 'exception') ? $response->exception : null;
        if ($renderedException instanceof ValidationException) {
            $this->record($request, $action, $attempt, 'validation_failed');
        } elseif ($renderedException instanceof AuthorizationException || $response->getStatusCode() === 403) {
            $this->record($request, $action, $attempt);
        }

        return $response;
    }

    private function record(Request $request, SecurityAuditAction $action, ProtectedAttempt $attempt, string $reason = 'policy_denied'): void
    {
        if ($attempt->failureObserved || ! $request->user() instanceof User) {
            return;
        }
        try {
            $connection = DB::connection();
            $this->audit->appendObservation($connection, $this->events->rejected(
                $this->events->context($request->user()), $action, $action->resourceTypes()[0], null, $reason, false,
            ));
            $attempt->failureObserved = true;
        } catch (Throwable) {
            throw new ServiceUnavailableHttpException(null, 'The action was denied and security auditing is unavailable. No protected action was admitted.');
        }
    }
}
