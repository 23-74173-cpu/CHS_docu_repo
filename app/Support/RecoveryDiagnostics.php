<?php

namespace App\Support;

use Illuminate\Http\Request;

final class RecoveryDiagnostics
{
    public static function sensitive(Request $request): bool
    {
        // Path-based so failures before route matching are protected too.
        return $request->is('forgot-password', 'forgot-password/*', 'reset-password', 'reset-password/*');
    }

    public static function process(Request $request): string
    {
        $path = match (true) {
            $request->is('reset-password', 'reset-password/*') => 'reset-password/[REDACTED]',
            $request->is('forgot-password', 'forgot-password/*') => 'forgot-password',
            default => $request->path(),
        };

        return strtoupper($request->method()).' '.$path;
    }
}
