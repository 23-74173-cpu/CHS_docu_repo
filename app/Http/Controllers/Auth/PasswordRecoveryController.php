<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasswordRecovery;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PasswordRecoveryController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request, PasswordRecovery $recovery): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $recovery->sendResetLink($data['email']);

        return back()->with('status', 'If an eligible account exists and recovery is enabled, instructions will be sent to its verified email address.');
    }

    public function resetForm(string $token): View
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    public function reset(Request $request, string $token, PasswordRecovery $recovery): RedirectResponse
    {
        if (! config('password-recovery.enabled')) {
            throw ValidationException::withMessages([
                'email' => 'This reset link is invalid or expired. Request another link.',
            ]);
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ]);

        $status = $recovery->reset([
            'email' => $data['email'],
            'token' => $token,
            'password' => $data['password'],
        ]);

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This reset link is invalid or expired. Request another link.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Password reset. Sign in with your new password.');
    }
}
