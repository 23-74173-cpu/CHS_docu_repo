<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class EmailVerificationController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        if (config('email-notifications.enabled') !== true) {
            return back()->withErrors(['email' => 'Email delivery is currently disabled.']);
        }

        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Your email address is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'A verification link was sent to your current email address.');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();
        }

        return redirect()->route('member.profile')->with('status', 'Your email address is verified.');
    }
}
