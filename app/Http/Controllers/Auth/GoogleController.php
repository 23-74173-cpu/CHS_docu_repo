<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

/**
 * Google sign-in / first-time sign-up.
 *
 * Rules (all enforced server-side on the callback):
 * - verified Google account on an allowed domain (config/auth-google.php)
 * - existing verified email links instead of duplicating
 * - new accounts are always role=member, no committee, no position,
 *   no password — Google sign-up can never create an admin
 */
class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $driver = Socialite::driver('google');

        // Hint only; the domain is re-checked server-side on callback.
        $domains = config('auth-google.allowed_domains', []);
        if (count($domains) === 1) {
            $driver->with(['hd' => $domains[0]]);
        }

        return $driver->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in was cancelled or failed. Please try again.',
            ]);
        }

        $email = strtolower(trim((string) $google->getEmail()));

        if ($email === '' || ! $this->emailVerified($google)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your Google account email is not verified.',
            ]);
        }

        if (! $this->domainAllowed($email)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Only '.implode(', ', config('auth-google.allowed_domains', [])).' accounts may sign in.',
            ]);
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            // Never escalate: linking must not change role, committee, or position.
            if ($user->google_id === null) {
                $user->google_id = $google->getId();
            }
            if ($user->avatar === null) {
                $user->avatar = $google->getAvatar();
            }
            $user->save();
        } else {
            $user = User::create([
                'name' => $google->getName() ?: explode('@', $email)[0],
                'email' => $email,
                'password' => null,
                'role' => User::ROLE_MEMBER,
                'committee_key' => null,
                'position' => null,
                'google_id' => $google->getId(),
                'avatar' => $google->getAvatar(),
            ]);
        }

        Auth::login($user->refresh(), true);
        request()->session()->regenerate();

        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('member.dashboard')
        );
    }

    private function emailVerified($google): bool
    {
        return (bool) ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false);
    }

    private function domainAllowed(string $email): bool
    {
        $domains = array_map('strtolower', config('auth-google.allowed_domains', []));
        if ($domains === []) {
            return false;
        }
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        return in_array($domain, $domains, true);
    }
}
