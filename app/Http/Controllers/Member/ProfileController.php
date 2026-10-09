<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = request()->user();

        $committeeName = null;
        if ($user->committee_key) {
            try {
                $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
                $committeeName = collect($committees)->firstWhere('id', $user->committee_key)['name'] ?? $user->committee_key;
            } catch (\Throwable) {
                $committeeName = $user->committee_key;
            }
        }

        return view('member.profile', ['member' => $user, 'committeeName' => $committeeName]);
    }

    /** Personal information section: name + email. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        $user->update($data);

        return back()->with('status', 'Personal information saved.');
    }

    /** Profile photo section: upload a new photo. */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $user = $request->user();
        $this->deleteStoredPhoto($user);
        $stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');
        $user->photo_path = Storage::disk('public')->url($stored);
        $user->save();

        return back()->with('status', 'Profile photo updated.');
    }

    /** Profile photo section: remove the current photo. */
    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->deleteStoredPhoto($user);
        $user->photo_path = null;
        $user->save();

        return back()->with('status', 'Profile photo removed.');
    }

    /** Password section: change password (password accounts only). */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->password === null, 403, 'This account signs in with Google and has no password to change.');

        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $user->password = Hash::make($request->input('password'));
        $user->save();

        return back()->with('status', 'Password changed.');
    }

    private function deleteStoredPhoto($user): void
    {
        if ($user->photo_path && str_starts_with($user->photo_path, '/storage/'.UimContent::IMAGE_DIR.'/')) {
            Storage::disk('public')->delete(UimContent::IMAGE_DIR.'/'.basename($user->photo_path));
        }
    }
}
