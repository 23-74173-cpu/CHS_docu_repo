<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AccountSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $activeSessionId = AccountSession::activeSessionId($user);

        if ($activeSessionId === null || hash_equals($activeSessionId, $request->session()->getId())) {
            return $next($request);
        }

        AccountSession::logout($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $loginRoute = $user->isAdmin() ? 'admin.login' : 'member.login';

        return redirect()->route($loginRoute)->withErrors([
            'email' => 'You were signed out because your account was used to sign in on another device.',
        ]);
    }
}
