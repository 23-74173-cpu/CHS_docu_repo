<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\CommitteeRegistry;
use App\Services\ProtectedProfileChanges;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = request()->user();

        $committeeNames = collect(CommitteeRegistry::options())
            ->only($user->committeeKeys())
            ->values();
        $committeeName = $committeeNames->implode(', ');

        return view('member.profile', [
            'member' => $user,
            'committeeName' => $committeeName,
            'assignments' => $user->committeeAssignments()->active()->get(),
        ]);
    }

    /** Personal information section: name + email. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        app(ProtectedProfileChanges::class)->update($request, $data);

        return back()->with('status', 'Personal information saved.');
    }

    /** Profile photo section: upload a new photo. */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $pending = app(ProtectedProfileChanges::class)->photo($request, false);

        return back()->with('status', $pending ? 'Profile photo updated. Old-photo cleanup or its outcome logging needs attention; do not repeat the upload.' : 'Profile photo updated.')
            ->with('status_outcome', $pending ? 'committed_pending' : 'saved');
    }

    /** Profile photo section: remove the current photo. */
    public function destroyPhoto(Request $request): RedirectResponse
    {
        $pending = app(ProtectedProfileChanges::class)->photo($request, true);

        return back()->with('status', $pending ? 'Profile photo removed. File cleanup or its outcome logging needs attention; do not repeat the removal.' : 'Profile photo removed.')
            ->with('status_outcome', $pending ? 'committed_pending' : 'saved');
    }

    /** Password section: change password (password accounts only). */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ]);

        app(ProtectedProfileChanges::class)->password($request, $data['password']);

        return back()->with('status', 'Password changed.');
    }
}
