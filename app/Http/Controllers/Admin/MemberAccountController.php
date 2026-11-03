<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\AccountSession;
use App\Services\CommitteeRegistry;
use App\Services\UimContent;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MemberAccountController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manageMembers', User::class);
        $quickPositions = ['Project Head', 'Facilitating Officer', 'Secretariat'];
        $selectedPosition = in_array($request->query('position'), $quickPositions, true) ? $request->query('position') : null;

        $members = User::where('role', User::ROLE_MEMBER)
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.str_replace(['%', '_'], '', (string) $request->query('q')).'%';
                $query->where(fn ($w) => $w->where('name', 'like', $q)->orWhere('email', 'like', $q));
            })
            ->when($request->query('committee') === 'unassigned', fn ($query) => $query
                ->whereNull('committee_key')->whereDoesntHave('activeCommitteeAssignments'))
            ->when(
                $request->filled('committee') && $request->query('committee') !== 'unassigned',
                fn ($query) => $query->where(function ($query) use ($request): void {
                    $query->where('committee_key', $request->query('committee'))
                        ->orWhereHas('activeCommitteeAssignments', fn ($assignments) => $assignments->where('committee_key', $request->query('committee')));
                })
            )
            ->when($selectedPosition, fn ($query) => $query->whereHas('activeCommitteeAssignments', fn ($assignments) => $assignments->where('position', $selectedPosition)))
            ->with('activeCommitteeAssignments')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $modalMember = new User;
        $modalMode = 'create';
        if ($request->filled('edit')) {
            $found = User::where('role', User::ROLE_MEMBER)->with('committeeAssignments')->findOrFail($request->query('edit'));
            abort_if($found->isAdmin(), 403);
            $modalMember = $found;
            $modalMode = 'edit';
        }

        $committees = $this->committeeOptions();
        $positionFilterCounts = UserCommitteeAssignment::query()
            ->active()
            ->whereIn('position', $quickPositions)
            ->whereHas('user', fn ($users) => $users->where('role', User::ROLE_MEMBER))
            ->select('position')
            ->selectRaw('COUNT(DISTINCT user_id) as account_count')
            ->groupBy('position')
            ->get()
            ->pluck('account_count', 'position');

        return view('admin.members', [
            'members' => $members,
            'modalMember' => $modalMember,
            'modalMode' => $modalMode,
            'committees' => $committees,
            'committeeAbbr' => $this->committeeAbbr(),
            'positionFilterCounts' => $positionFilterCounts,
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
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
            'committee_key' => ['nullable', 'string', 'max:60', Rule::in(UimContent::knownCommitteeIds())],
            'position' => ['nullable', 'string', 'max:120'],
            'assignments' => ['nullable', 'array', 'max:20'],
            'assignments.*.committee_key' => ['required', 'string', 'max:60', Rule::in(UimContent::knownCommitteeIds())],
            'assignments.*.position' => ['nullable', 'string', 'max:120'],
            'assignments.*.position_preset' => ['nullable', 'string', Rule::in([...$this->positionChoices(), 'Other'])],
            'assignments.*.position_other' => ['nullable', 'string', 'max:120'],
            'assignments.*.active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $assignments = $this->validatedAssignments($request, $data);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_MEMBER,
            'committee_key' => $assignments[0]['committee_key'] ?? null,
            'position' => $assignments[0]['position'] ?? null,
        ]);
        $this->syncAssignments($user, $assignments, $request->user());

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
            'password' => ['nullable', 'string', 'confirmed', PasswordPolicy::rule()],
            'committee_key' => ['nullable', 'string', 'max:60', Rule::in(UimContent::knownCommitteeIds())],
            'position' => ['nullable', 'string', 'max:120'],
            'assignments' => ['nullable', 'array', 'max:20'],
            'assignments.*.committee_key' => ['required', 'string', 'max:60', Rule::in(UimContent::knownCommitteeIds())],
            'assignments.*.position' => ['nullable', 'string', 'max:120'],
            'assignments.*.position_preset' => ['nullable', 'string', Rule::in([...$this->positionChoices(), 'Other'])],
            'assignments.*.position_other' => ['nullable', 'string', 'max:120'],
            'assignments.*.active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $member->name = $data['name'];
        $member->email = $data['email'];
        $assignments = $this->validatedAssignments($request, $data);
        $member->committee_key = $assignments[0]['committee_key'] ?? null;
        $member->position = $assignments[0]['position'] ?? null;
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
        DB::transaction(function () use ($member, $assignments, $request): void {
            $member->save();
            $this->syncAssignments($member, $assignments, $request->user());
        });

        return redirect()->route('admin.members')->with('status', 'Member account updated.');
    }

    public function destroy(User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);
        AccountSession::revoke($member);
        $this->deleteProfilePhoto($member);
        DB::transaction(function () use ($member): void {
            $personalFolderIds = Folder::query()
                ->where('owner_id', $member->id)
                ->where('scope', Folder::SCOPE_PERSONAL)
                ->pluck('id');

            if ($personalFolderIds->isNotEmpty()) {
                $member->folderPlacements()->delete();
                FolderActivity::query()->whereIn('folder_id', $personalFolderIds)->delete();
                FolderGrant::query()->whereIn('folder_id', $personalFolderIds)->delete();
                $member->personalFolders()->whereNull('parent_id')->update(['parent_id' => null]);
                $personalFolderIdsByDepth = Folder::query()
                    ->whereIn('id', $personalFolderIds)
                    ->orderByDesc('depth')
                    ->pluck('id');
                foreach ($personalFolderIdsByDepth as $folderId) {
                    Folder::query()->whereKey($folderId)->delete();
                }
            }

            $member->delete();
        });

        return redirect()->route('admin.members')->with('status', 'Member account removed.');
    }

    private function deleteProfilePhoto(User $member): void
    {
        if ($member->photo_path && str_starts_with($member->photo_path, '/storage/'.UimContent::IMAGE_DIR.'/')) {
            Storage::disk('public')->delete(UimContent::IMAGE_DIR.'/'.basename($member->photo_path));
        }
    }

    /** @return array<int, array{committee_key: string, position: string, active: bool}> */
    private function validatedAssignments(Request $request, array $data): array
    {
        $assignments = $data['assignments'] ?? [];
        if ($assignments === [] && ! empty($data['committee_key'])) {
            $assignments = [[
                'committee_key' => $data['committee_key'],
                'position' => $data['position'] ?: 'Member',
                'active' => true,
            ]];
        }

        $normalized = collect($assignments)->map(function (array $assignment): array {
            $preset = trim((string) ($assignment['position_preset'] ?? ''));
            $custom = trim((string) ($assignment['position_other'] ?? ''));
            $position = $preset === 'Other'
                ? $custom
                : ($preset !== '' ? $preset : trim((string) ($assignment['position'] ?? '')));

            if ($preset === 'Other' && $position === '') {
                throw ValidationException::withMessages(['assignments' => 'Enter a custom position when Other is selected.']);
            }

            return [
                'committee_key' => $assignment['committee_key'],
                'position' => $position,
                'active' => (bool) ($assignment['active'] ?? true),
            ];
        })->filter(fn (array $assignment): bool => $assignment['active'])->values()->all();

        $duplicates = collect($normalized)->map(fn (array $assignment): string => $assignment['committee_key'].'|'.strtolower($assignment['position']))->duplicates();
        if ($duplicates->isNotEmpty()) {
            throw ValidationException::withMessages(['assignments' => 'Each committee and position combination may appear only once.']);
        }

        return $normalized;
    }

    /** @param array<int, array{committee_key: string, position: string, active: bool}> $assignments */
    private function syncAssignments(User $member, array $assignments, User $actor): void
    {
        $member->committeeAssignments()->update(['active' => false]);

        foreach ($assignments as $assignment) {
            $member->committeeAssignments()->updateOrCreate(
                [
                    'committee_key' => $assignment['committee_key'],
                    'position' => $assignment['position'],
                ],
                ['active' => true, 'expires_at' => null],
            );
        }

        Log::info('Member committee assignments synchronized', [
            'actor_id' => $actor->id,
            'member_id' => $member->id,
            'assignments' => $assignments,
        ]);
    }

    private function committeeOptions(): array
    {
        return UimContent::operationalCommitteeOptions();
    }

    /** @return array<int, string> */
    private function positionChoices(): array
    {
        return config('committees.member_positions', []);
    }

    private function committeeAbbr(): array
    {
        return CommitteeRegistry::abbrMap();
    }
}
