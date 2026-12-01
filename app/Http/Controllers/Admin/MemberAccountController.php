<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMemberAccountRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeRegistry;
use App\Services\MemberAccountChanges;
use App\Services\ProtectedAdministration;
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
        $storedPhoto = $request->hasFile('photo')
            ? $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public')
            : null;

        try {
            DB::transaction(function () use ($data, $assignments, $request, $storedPhoto): void {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => User::ROLE_MEMBER,
                    'committee_key' => $assignments[0]['committee_key'] ?? null,
                    'position' => $assignments[0]['position'] ?? null,
                    'photo_path' => $storedPhoto !== null ? Storage::disk('public')->url($storedPhoto) : null,
                ]);
                $this->syncAssignments($user, $assignments, $request->user());
            });
        } catch (\Throwable $e) {
            if ($storedPhoto !== null) {
                Storage::disk('public')->delete($storedPhoto);
            }

            throw $e;
        }

        return redirect()->route('admin.members')->with('status', 'Member account created.');
    }

    public function edit(User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);

        return redirect()->route('admin.members', ['modal' => 'memberModal', 'edit' => $member->id]);
    }

    public function update(UpdateMemberAccountRequest $request, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);

        $data = $request->validated();
        $assignments = $this->validatedAssignments($request, $data);
        $pending = app(MemberAccountChanges::class)->update($request, $member, $data, $assignments);
        $passwordChanged = is_string($data['password'] ?? null) && $data['password'] !== '';

        return redirect()->route('admin.members')->with('status', $pending
            ? 'Member account updated. Session/media cleanup or outcome logging needs attention; do not repeat the save.'
            : ($passwordChanged ? 'Member account updated. The member must sign in again with the new password.' : 'Member account updated.'))
            ->with('status_outcome', $pending ? 'committed_pending' : 'saved');
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_if($member->isAdmin(), 403);
        $pending = app(ProtectedAdministration::class)->deleteMember($request, $member);

        return redirect()->route('admin.members')->with('status', $pending ? 'Member account removed. Cleanup or its outcome logging needs attention; do not repeat the deletion.' : 'Member account removed.')
            ->with('status_outcome', $pending ? 'committed_pending' : 'saved');
    }

    /** @return array<int, array{committee_key: string, position: string, active: bool}> */
    private function validatedAssignments(Request $request, array $data): array
    {
        $assignments = $data['assignments'] ?? [];
        if ($assignments === [] && ! $request->boolean('assignments_present') && ! empty($data['committee_key'])) {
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
