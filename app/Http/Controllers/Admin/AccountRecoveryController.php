<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProtectedAdministration;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AccountRecoveryController extends Controller
{
    public function reset(Request $request, User $account, ProtectedAdministration $administration): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ]);

        $pending = $administration->resetPassword($request, $account, $data['password']);

        return back()->with('status', $pending
            ? 'Password reset and account sessions revoked. Session-cache cleanup needs attention; do not repeat the reset.'
            : 'Password reset and account sessions revoked. Share the temporary password through an approved channel, not UIM email.')
            ->with('status_outcome', $pending ? 'committed_pending' : 'saved');
    }
}
