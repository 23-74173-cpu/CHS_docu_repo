<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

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
    public function redirect(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->intended($this->dashboardUrl($request->user()));
        }

        $driver = Socialite::driver('google');

        // Hint only; the domain is re-checked server-side on callback.
        $domains = config('auth-google.allowed_domains', []);
        if (count($domains) === 1) {
            $driver->with(['hd' => $domains[0]]);
        }

        return $driver->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->intended($this->dashboardUrl($request->user()));
        }

        // Google sends the user back with ?error=access_denied when consent
        // is refused. Handle it before touching Socialite at all.
        if ($request->query('error') !== null) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in was cancelled. Please try again or use your password.',
            ]);
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            // Expired/mismatched OAuth state: session expired, the sign-in
            // took too long, or the browser switched hosts mid-flow
            // (localhost vs 127.0.0.1 use different sessions).
            Log::warning('Google sign-in invalid state: '.$e->getMessage());

            return redirect()->route('login')->withErrors([
                'email' => 'Your Google sign-in session expired. Please try again from the same browser address.',
            ]);
        } catch (\Throwable $e) {
            // Network failures, provider errors, userinfo problems, etc.
            // Log the message only — never tokens, secrets, or raw payloads.
            Log::warning('Google sign-in failed: '.$e->getMessage());

            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in failed, please try again.',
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
            // Linking happens only here, after the verified-email + domain gates.
            if ($user->google_id === null) {
                $user->google_id = $google->getId();
            }
            if ($user->avatar === null && ! $user->photo_path) {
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

        return redirect()->intended($this->dashboardUrl($user));
    }

    private function dashboardUrl(User $user): string
    {
        return $user->isAdmin()
            ? route('admin.dashboard')
            : route('member.dashboard');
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
