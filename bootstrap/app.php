<?php

use App\Http\Middleware\AuditProtectedDenials;
use App\Http\Middleware\BackupWriteGuard;
use App\Http\Middleware\CaptureActorPassword;
use App\Http\Middleware\EnsureActiveSession;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RestoreFormContext;
use App\Http\Middleware\SecurityHeaders;
use App\Support\RecoveryDiagnostics;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpResponseException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // URL validation must reject controls, not silently trim them away.
        $middleware->trimStrings(except: ['google_form_url', 'actor_password']);
        // Baseline security headers on every response (see the middleware for
        // the header set and report-only CSP).
        // Run before route/session processing; default is inactive.
        $middleware->prepend(BackupWriteGuard::class);
        $middleware->prepend(CaptureActorPassword::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [RestoreFormContext::class, AuditProtectedDenials::class]);

        // Trusted reverse proxies are applied in
        // App\Providers\ProductionConfigurationGuard::boot(), after the
        // environment/configuration is loaded, so a cached production config
        // and a file-based .env are both honoured. Production refuses to boot
        // when the list is unset or "*"; non-production keeps Laravel's
        // permissive default.
        $middleware->alias([
            'role' => EnsureRole::class,
            'active.session' => EnsureActiveSession::class,
        ]);
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin/*') || $request->is('member/*')) {
                return route('login');
            }

            return '/';
        });
        $middleware->redirectUsersTo(function (Request $request) {
            return $request->user()?->isAdmin()
                ? route('admin.dashboard')
                : route('member.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['actor_password', 'current_password', 'password', 'password_confirmation', 'token']);
        // Reporting precedes rendering. This gate also precedes exception-owned
        // report()/context() methods; a report callback would be too late.
        $exceptions->dontReportWhen(fn (Throwable $e): bool => app()->bound('request')
            && RecoveryDiagnostics::sensitive(app('request')));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Branded error pages (resources/views/errors/*). In debug mode the
        // default verbose pages stay untouched except for recovery; in production every
        // known status renders a plain-language page with a support reference
        // ID, and JSON callers get the same message + ID as JSON.
        $exceptions->render(function (Throwable $e, Request $request) {
            $sensitiveRecovery = RecoveryDiagnostics::sensitive($request);
            if (config('app.debug') && ! $sensitiveRecovery) {
                return null;
            }

            // Framework-owned flows keep their default responses: guest
            // redirects, validation back-redirects, and thrown responses.
            if ($e instanceof AuthenticationException
                || $e instanceof ValidationException
                || $e instanceof HttpResponseException) {
                return null;
            }

            $code = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            $titles = [
                401 => ['Sign in required', 'You need to sign in to see this page.'],
                403 => ['Not allowed here', "You don't have access to this page. If you think you should, ask an administrator."],
                404 => ['Page or file unavailable', 'This page or file may have moved, been removed, or may not be available to your account. If you believe you should have access, contact an administrator.'],
                409 => ['Item changed', 'This item changed. Reload it before trying again.'],
                413 => ['File too large', 'The file exceeds this server’s upload limit. Choose a smaller file.'],
                419 => ['Your session expired', 'Your session expired while you were away. Sign in again to continue.'],
                429 => ['Too many requests', "You've sent a lot of requests in a short time. Wait a moment, then try again."],
                500 => ['Something went wrong', "Sorry — something broke on our side. We've logged the problem and will look into it."],
                503 => ['Service unavailable', $request->isMethod('get')
                    ? 'This service is temporarily unavailable. Reload this page later.'
                    : 'We couldn’t confirm whether the change completed. Check the current state before trying again. Do not repeat this change.'],
            ];
            // Generic fallback that reveals nothing: unmapped 4xx borrow the
            // "not found" page, unmapped 5xx the server-error page — while the
            // TRUE status code is always preserved on the response.
            $known = isset($titles[$code]);
            $display = $known ? $code : ($code >= 500 ? 500 : 404);
            [$title, $explanation] = $titles[$display];
            $view = in_array($display, [409, 413], true) ? 'errors.layout' : "errors.{$display}";

            // Short reference shown on the page and logged server-side (5xx)
            // so support can correlate reports. Logging must never break
            // error rendering itself.
            $ref = substr(str_replace('-', '', (string) Str::uuid()), 0, 12);
            $section = match (true) {
                $request->is('member/documents*'), $request->is('admin/documents*') => 'Documents',
                $request->is('member/search*'), $request->is('admin/search*') => 'Search',
                $request->is('member/*') => 'Member portal',
                $request->is('admin/*') => 'Admin portal',
                $request->is('api/*') => 'API',
                default => 'Website',
            };
            $process = RecoveryDiagnostics::process($request);
            if ($code >= 500) {
                try {
                    Log::error("HTTP {$code} [{$section}]: ".($sensitiveRecovery ? 'Recovery request failed.' : $e->getMessage()), [
                        'ref' => $ref,
                        'section' => $section,
                        'process' => $process,
                    ] + ($sensitiveRecovery ? [] : ['exception' => $e]));
                } catch (Throwable) {
                    // Error rendering must survive a broken log channel.
                }
            }

            $retryAfter = $e instanceof HttpExceptionInterface ? ($e->getHeaders()['Retry-After'] ?? null) : null;
            $headers = is_scalar($retryAfter) && ctype_digit((string) $retryAfter)
                ? ['Retry-After' => (string) $retryAfter] : [];

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $explanation,
                    'ref' => $ref,
                    'section' => $section,
                    'process' => $process,
                ], $code, $headers);
            }

            // Role-aware primary action. Auth/session/cache may all be down;
            // any failure degrades to the guest link. No database calls here.
            try {
                $role = auth()->user()?->role;
            } catch (Throwable) {
                $role = null;
            }
            try {
                [$homeUrl, $homeLabel] = match ($role) {
                    'admin' => [route('admin.dashboard', [], false), 'Go to admin dashboard'],
                    'member' => [route('member.dashboard', [], false), 'Go to member dashboard'],
                    default => ['/', 'Back to home'],
                };
            } catch (Throwable) {
                [$homeUrl, $homeLabel] = ['/', 'Back to home'];
            }

            $intendedPreserved = false;
            if (! $sensitiveRecovery && $code === 419 && $request->isMethod('get')) {
                // One-click return: remember the safe relative path so the
                // next sign-in lands back where the user was. GET only — a
                // POST target could not be replayed after login anyway.
                try {
                    $request->session()->put('url.intended', '/'.ltrim($request->path(), '/'));
                    $intendedPreserved = true;
                } catch (Throwable) {
                    // Session may be down; plain sign-in still works.
                }
            }

            return response()->view($view, [
                'code' => $code,
                'title' => $title,
                'explanation' => $explanation,
                'ref' => $ref,
                'section' => $section,
                'process' => $process,
                'homeUrl' => $homeUrl,
                'homeLabel' => $homeLabel,
                'primaryUrl' => match ($code) {
                    401, 419 => '/login',
                    429, 503 => $sensitiveRecovery ? '/forgot-password' : ($request->isMethod('get') ? $request->fullUrl() : $homeUrl),
                    default => $homeUrl,
                },
                'primaryLabel' => match ($code) {
                    401, 419 => 'Sign in again',
                    429 => $request->isMethod('get') ? 'Reload page' : $homeLabel,
                    503 => $request->isMethod('get') ? 'Reload page' : 'Check current state',
                    default => $homeLabel,
                },
                'retryAfter' => is_numeric($retryAfter) ? (int) $retryAfter : null,
                'intendedPreserved' => $intendedPreserved,
            ], $code, $headers);
        });
    })->create();

// PHP's built-in server omits inherited variables from $_SERVER with GPCS.
$storagePath = Env::get('LARAVEL_STORAGE_PATH');
if (is_string($storagePath) && $storagePath !== '') {
    $app->useStoragePath($storagePath);
}

return $app;
