<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AccountSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

abstract class PortalLoginController extends Controller
{
    abstract protected function role(): string;

    abstract protected function loginView(): string;

    abstract protected function loginStoreRoute(): string;

    abstract protected function dashboardRoute(): string;

    abstract protected function loginRoute(): string;

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended(route($this->dashboardRoute()));
        }

        return view($this->loginView(), [
            'action' => route($this->loginStoreRoute()),
            'portal' => $this->role(),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        if ($user->role !== $this->role()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Redirect explicitly: back() is unreliable here because the
            // session (and its previous-URL) was just invalidated.
            return redirect()->route($this->loginRoute())->withErrors([
                'email' => 'This portal is for '.$this->role().' accounts. Please use the correct login page.',
            ])->onlyInput('email');
        }

        AccountSession::establish($user, $request->boolean('remember'));

        return redirect()->intended(route($this->dashboardRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        AccountSession::logout($request->user());
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($this->loginRoute());
    }
}
