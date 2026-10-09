<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\UpdateProfileRequest;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        if ($request->hasFile('photo')) {
            if ($user->photo_path && str_starts_with($user->photo_path, '/storage/'.UimContent::IMAGE_DIR.'/')) {
                Storage::disk('public')->delete(UimContent::IMAGE_DIR.'/'.basename($user->photo_path));
            }
            $stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');
            $data['photo_path'] = Storage::disk('public')->url($stored);
        }

        $user->update($data);

        return back()->with('status', 'Profile updated.');
    }
}
