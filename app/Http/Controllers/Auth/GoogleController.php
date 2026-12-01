<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Google sign-in for existing UIM accounts.
 *
 * Rules (all enforced server-side on the callback):
 * - verified Google account on an allowed domain (config/auth-google.php)
 * - an existing UIM account must match by Google subject or verified email
 * - Google sign-in never creates accounts or changes authorization fields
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

        if ($email === '' || ! $this->googleIdentityIsValid($google, $email)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your Google account could not be verified for this workspace.',
            ]);
        }

        $googleId = trim((string) $google->getId());
        $googleUser = User::where('google_id', $googleId)->first();
        $emailUser = User::where('email', $email)->first();

        if ($googleUser && strtolower((string) $googleUser->email) !== $email) {
            Log::warning('Google sign-in subject/email mismatch', ['user_id' => $googleUser->id]);

            return redirect()->route('login')->withErrors([
                'email' => 'This Google account is not authorized for UIM.',
            ]);
        }

        $user = $googleUser ?? $emailUser;

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'This Google account is not authorized for UIM.',
            ]);
        }

        // Linking an existing account never changes role, committee, or position.
        if ($user->google_id === null) {
            $user->google_id = $googleId;
        }
        // googleIdentityIsValid has confirmed ownership of this exact current address.
        $user->email_verified_at = now();
        if ($user->avatar === null && ! $user->photo_path) {
            $user->avatar = $google->getAvatar();
        }
        $user->save();

        AccountSession::establish($user->refresh(), true);

        return redirect()->intended($this->dashboardUrl($user));
    }

    private function dashboardUrl(User $user): string
    {
        return $user->isAdmin()
            ? route('admin.dashboard')
            : route('member.dashboard');
    }

    private function googleIdentityIsValid($google, string $email): bool
    {
        $claims = is_array($google->user ?? null) ? $google->user : [];
        $emailVerified = (bool) ($claims['email_verified'] ?? $claims['verified_email'] ?? false);
        $hostedDomain = strtolower(trim((string) ($claims['hd'] ?? '')));
        $emailDomain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        return trim((string) $google->getId()) !== ''
            && $emailVerified
            && $this->domainAllowed($email)
            && $hostedDomain !== ''
            && hash_equals($emailDomain, $hostedDomain)
            && in_array($hostedDomain, array_map('strtolower', config('auth-google.allowed_domains', [])), true);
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
