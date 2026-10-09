<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Models\User;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class MemberAccountController extends Controller
{
    public function index(): View
    {
        $this->authorize('manageMembers', User::class);

        $members = User::where('role', User::ROLE_MEMBER)->orderBy('name')->paginate(20);

        return view('admin.members', ['members' => $members]);
    }

    public function create(): View
    {
        $this->authorize('manageMembers', User::class);

        return view('admin.member-form', ['member' => new User(), 'committees' => $this->committeeOptions()]);
    }

    public function store(\Illuminate\Http\Request $request): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'committee_key' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:120'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_MEMBER,
            'committee_key' => $data['committee_key'] ?: null,
            'position' => $data['position'] ?: null,
        ]);

        return redirect()->route('admin.members')->with('status', 'Member account created.');
    }

    public function edit(User $member): RedirectResponse|View
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);

        return view('admin.member-form', ['member' => $member, 'committees' => $this->committeeOptions()]);
    }

    public function update(\Illuminate\Http\Request $request, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->id)],
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)],
            'committee_key' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:120'],
        ]);

        $member->name = $data['name'];
        $member->email = $data['email'];
        $member->committee_key = $data['committee_key'] ?: null;
        $member->position = $data['position'] ?: null;
        if (! empty($data['password'])) {
            $member->password = Hash::make($data['password']);
        }
        $member->save();

        return redirect()->route('admin.members')->with('status', 'Member account updated.');
    }

    public function destroy(User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);
        $member->delete();

        return redirect()->route('admin.members')->with('status', 'Member account removed.');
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
}
