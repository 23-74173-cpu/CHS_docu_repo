<?php

namespace App\Http\Middleware;

use App\Services\BackupMaintenanceGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP admission barrier for a planned backup maintenance window.
 *
 * The marker is private application storage, not a public URL. A shared
 * lock is held for the complete request so the gate can wait for admitted
 * HTTP work to finish. This does NOT drain queue, scheduler, CLI, or other
 * writers outside the HTTP request pipeline.
 */
class BackupWriteGuard
{
    public function __construct(
        private readonly ?string $markerPath = null
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $path = $this->markerPath
            ?? storage_path('framework/backup-write-gate');

        try {
            $lock = BackupMaintenanceGate::acquireRequestLock($path);
        } catch (\RuntimeException) {
            return $this->unavailable();
        }

        try {
            // Treat files, directories and symbolic links as active markers.
            // A missing marker is the normal, disabled state.
            if (is_file($path) || is_dir($path) || is_link($path)) {
                return $this->unavailable();
            }

            return $next($request);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function unavailable(): Response
    {
        return new Response(
            'The service is temporarily unavailable for maintenance.',
            Response::HTTP_SERVICE_UNAVAILABLE,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Retry-After' => '120',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
