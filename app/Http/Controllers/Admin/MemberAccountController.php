<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UimContent;
use App\Services\AccountSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class MemberAccountController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manageMembers', User::class);

        $members = User::where('role', User::ROLE_MEMBER)
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
                $query->where(fn ($w) => $w->where('name', 'like', $q)->orWhere('email', 'like', $q));
            })
            ->when($request->query('committee') === 'unassigned', fn ($query) => $query->whereNull('committee_key'))
            ->when(
                $request->filled('committee') && $request->query('committee') !== 'unassigned',
                fn ($query) => $query->where('committee_key', $request->query('committee'))
            )
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $modalMember = new User;
        $modalMode = 'create';
        if ($request->filled('edit')) {
            $found = User::where('role', User::ROLE_MEMBER)->findOrFail($request->query('edit'));
            abort_if($found->isAdmin(), 403);
            $modalMember = $found;
            $modalMode = 'edit';
        }

        $committees = $this->committeeOptions();

        return view('admin.members', [
            'members' => $members,
            'modalMember' => $modalMember,
            'modalMode' => $modalMode,
            'committees' => $committees,
            'committeeAbbr' => $this->committeeAbbr(),
        ]);
    }

    /**
     * One modal form lives on the index. The old page route redirects there
     * and auto-opens the modal (see ?modal= handling in uim-confirm.js).
     */
    public function create(): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        return redirect()->route('admin.members', ['modal' => 'memberModal']);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'committee_key' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_MEMBER,
            'committee_key' => $data['committee_key'] ?? null,
            'position' => $data['position'] ?? null,
        ]);

        if ($request->hasFile('photo')) {
            $stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');
            $user->photo_path = Storage::disk('public')->url($stored);
            $user->save();
        }

        return redirect()->route('admin.members')->with('status', 'Member account created.');
    }

    public function edit(User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);

        return redirect()->route('admin.members', ['modal' => 'memberModal', 'edit' => $member->id]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->id)],
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)],
            'committee_key' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $member->name = $data['name'];
        $member->email = $data['email'];
        $member->committee_key = $data['committee_key'] ?? null;
        $member->position = $data['position'] ?? null;
        if (! empty($data['password'])) {
            $member->password = Hash::make($data['password']);
        }
        if ($request->hasFile('photo')) {
            $this->deleteProfilePhoto($member);
            $stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');
            $member->photo_path = Storage::disk('public')->url($stored);
        } elseif ($request->boolean('remove_photo')) {
            $this->deleteProfilePhoto($member);
            $member->photo_path = null;
        }
        $member->save();

        return redirect()->route('admin.members')->with('status', 'Member account updated.');
    }

    public function destroy(User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);
        AccountSession::revoke($member);
        $this->deleteProfilePhoto($member);
        $member->delete();

        return redirect()->route('admin.members')->with('status', 'Member account removed.');
    }

    private function deleteProfilePhoto(User $member): void
    {
        if ($member->photo_path && str_starts_with($member->photo_path, '/storage/'.UimContent::IMAGE_DIR.'/')) {
            Storage::disk('public')->delete(UimContent::IMAGE_DIR.'/'.basename($member->photo_path));
        }
    }

    private function committeeOptions(): array
    {
        try {
            $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
        } catch (\Throwable) {
            return [];
        }

        return collect($committees)->mapWithKeys(fn ($c) => [$c['id'] => ($c['abbr'] ?? $c['id']).' — '.$c['name']])->all();
    }

    private function committeeAbbr(): array
    {
        try {
            $committees = UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? [];
        } catch (\Throwable) {
            return [];
        }

        return collect($committees)->mapWithKeys(fn ($c) => [$c['id'] => ($c['abbr'] ?? $c['id'])])->all();
    }
}
