<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DemoLoginController extends Controller
{
    /**
     * One-click sign-in for fictional demo accounts. Local-only: the route
     * 404s outside local/testing or when the explicit flag is off, accepts
     *
     * only demo.*@example.test addresses, and never places any credential
     * in markup, logs, or session data.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            in_array(app()->environment(), ['local', 'testing'], true) && config('demo.shortcuts') === true,
            404,
        );

        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = Str::lower(trim($data['email']));
        abort_unless(
            str_starts_with($email, 'demo.') && str_ends_with($email, '@'.config('demo.email_domain', 'example.test')),
            404,
        );

        $user = User::where('email', $email)->first();
        abort_if($user === null || ! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MEMBER], true), 404);

        AccountSession::establish($user, false);

        return redirect()->intended($user->isAdmin()
            ? route('admin.dashboard')
            : route('member.dashboard'));
    }
}
