<?php

namespace App\Policies;

use App\Models\CommitteeRequest;
use App\Models\User;

class CommitteeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->isMember() && $user->committeeKeys() !== []);
    }

    public function view(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $user->isAdmin()
            || ($user->isMember() && ((int) $committeeRequest->created_by === (int) $user->id
                || $user->belongsToCommittee($committeeRequest->committee_key)));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || ($user->isMember() && $user->committeeKeys() !== []);
    }

    public function update(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $this->view($user, $committeeRequest) && $committeeRequest->isPending();
    }

    public function delete(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $user->isAdmin() || ((int) $committeeRequest->created_by === (int) $user->id && $committeeRequest->isPending());
    }

    public function decide(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isPending()
            && ($user->isAdmin() || ($user->isMember() && $user->belongsToCommittee($committeeRequest->committee_key)));
    }

    public function updateRemarks(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->committee_key === 'cads'
            && ($user->isAdmin() || $user->isSecretariat());
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CommitteeRequest $committeeRequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CommitteeRequest $committeeRequest): bool
    {
        return false;
    }
}
