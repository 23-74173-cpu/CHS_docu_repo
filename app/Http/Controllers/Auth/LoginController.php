<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AccountSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Single sign-in for members and administrators. The account role
     * decides the destination; unknown roles are never let through.
     */
    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended($this->dashboardUrl(Auth::user()));
        }

        $redirect = $request->query('redirect');
        if (is_string($redirect) && $this->isSafeRedirect($redirect)) {
            $request->session()->put('url.intended', $redirect);
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        if (! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MEMBER], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Redirect explicitly: back() is unreliable here because the
            // session (and its previous-URL) was just invalidated.
            return redirect()->route('login')->withErrors([
                'email' => 'This account cannot sign in here.',
            ])->onlyInput('email');
        }

        AccountSession::establish($user, $request->boolean('remember'));

        return redirect()->intended($this->dashboardUrl($user));
    }

    /**
     * One logout for both portals: every sign-out returns to the public site.
     */
    public function destroy(Request $request): RedirectResponse
    {
        AccountSession::logout($request->user());
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function dashboardUrl(User $user): string
    {
        return $user->isAdmin()
            ? route('admin.dashboard')
            : route('member.dashboard');
    }

    private function isSafeRedirect(string $redirect): bool
    {
        return str_starts_with($redirect, '/')
            && ! str_starts_with($redirect, '//')
            && ! str_contains($redirect, '\\');
    }
}
