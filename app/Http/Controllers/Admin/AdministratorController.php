<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdministratorController extends Controller
{
    public function index(): View
    {
        $this->authorize('manageMembers', User::class);

        return view('admin.administrators', [
            'administrators' => User::query()->where('role', User::ROLE_ADMIN)->orderBy('name')->get(),
            'positions' => [
                User::ADMIN_POSITION_PRESIDENT => 'President',
                User::ADMIN_POSITION_VP_INTERNAL => 'Vice President for Internal Affairs',
                User::ADMIN_POSITION_VP_EXTERNAL => 'Vice President for External Affairs',
            ],
        ]);
    }

    public function updateScope(Request $request, User $administrator): RedirectResponse
    {
        $this->authorize('manageMembers', User::class);
        abort_unless($administrator->isAdmin(), 404);

        $data = $request->validate([
            'admin_role' => ['nullable', Rule::in([User::ADMIN_ROLE_ADVISER, User::ADMIN_ROLE_EXECUTIVE])],
            'admin_position' => ['nullable', Rule::in([
                User::ADMIN_POSITION_PRESIDENT,
                User::ADMIN_POSITION_VP_INTERNAL,
                User::ADMIN_POSITION_VP_EXTERNAL,
            ])],
        ]);

        $adminRole = $data['admin_role'] ?? null;
        $adminPosition = $data['admin_position'] ?? null;
        if (($adminRole === User::ADMIN_ROLE_EXECUTIVE) !== ($adminPosition !== null)) {
            throw ValidationException::withMessages(['admin_role' => 'Executive accounts require exactly one executive position.']);
        }
        if ($adminRole === User::ADMIN_ROLE_ADVISER && $adminPosition !== null) {
            throw ValidationException::withMessages(['admin_position' => 'The Adviser account cannot have an executive position.']);
        }
        if ($adminRole === User::ADMIN_ROLE_ADVISER
            && User::query()->where('admin_role', User::ADMIN_ROLE_ADVISER)->where('id', '!=', $administrator->id)->exists()) {
            throw ValidationException::withMessages(['admin_role' => 'Only one Adviser Super Admin may be active.']);
        }
        if ($adminRole === User::ADMIN_ROLE_EXECUTIVE
            && User::query()->where('admin_role', User::ADMIN_ROLE_EXECUTIVE)->where('admin_position', $adminPosition)->where('id', '!=', $administrator->id)->exists()) {
            throw ValidationException::withMessages(['admin_position' => 'That executive position is already assigned.']);
        }
        if ($administrator->isSuperAdmin() && $adminRole !== User::ADMIN_ROLE_ADVISER
            && User::query()->where('admin_role', User::ADMIN_ROLE_ADVISER)->count() <= 1) {
            throw ValidationException::withMessages(['admin_role' => 'The last Adviser Super Admin cannot be demoted.']);
        }

        $before = [$administrator->admin_role, $administrator->admin_position];
        $administrator->update([
            'admin_role' => $adminRole,
            'admin_position' => $adminPosition,
        ]);
        AccountSession::revoke($administrator);
        Log::info('Administrative scope changed', [
            'actor_id' => $request->user()->id,
            'administrator_id' => $administrator->id,
            'before' => $before,
            'after' => [$adminRole, $adminPosition],
        ]);

        return back()->with('status', 'Administrative account scope updated. The account must sign in again.');
    }
}
