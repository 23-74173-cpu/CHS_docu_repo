<?php

namespace App\Policies;

use App\Models\GuestRequest;
use App\Models\User;
use App\Services\CommitteeWorkflowAuthorities;

class GuestRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canBypassCommitteeScope() || ($user->isMember() && $user->committeeKeys() !== []);
    }

    public function view(User $user, GuestRequest $request): bool
    {
        return $user->canBypassCommitteeScope() || ($user->isMember() && $user->belongsToCommittee($request->committee_key));
    }

    public function confirmEmail(User $user, GuestRequest $request): bool
    {
        return $this->view($user, $request) && ($user->canManageSensitiveAdministration()
            || CommitteeWorkflowAuthorities::isEligibleReviewer($user, $request->committee_key)
            || CommitteeWorkflowAuthorities::isEligibleApprover($user, $request->committee_key));
    }

    public function claim(User $user, GuestRequest $request): bool
    {
        return $this->view($user, $request) && $request->status === GuestRequest::PENDING_REVIEW
            && $request->reviewer_id === null
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $request->committee_key);
    }

    public function forward(User $user, GuestRequest $request): bool
    {
        return $this->view($user, $request) && $request->status === GuestRequest::PENDING_REVIEW
            && (int) $request->reviewer_id === (int) $user->id
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $request->committee_key);
    }

    public function approve(User $user, GuestRequest $request): bool
    {
        return $this->view($user, $request) && $request->status === GuestRequest::PENDING_APPROVAL
            && (int) $request->approval_assignee_id === (int) $user->id
            && CommitteeWorkflowAuthorities::isEligibleApprover($user, $request->committee_key);
    }

    public function reject(User $user, GuestRequest $request): bool
    {
        return $this->forward($user, $request) || $this->approve($user, $request);
    }

    public function corrections(User $user, GuestRequest $request): bool
    {
        return $this->reject($user, $request);
    }

    public function deliver(User $user, GuestRequest $request): bool
    {
        return $request->committee_key !== 'cads'
            && $request->status === GuestRequest::APPROVED && $this->view($user, $request)
            && ($user->canManageSensitiveAdministration()
                || ((int) $request->approval_assignee_id === (int) $user->id
                    && CommitteeWorkflowAuthorities::isEligibleApprover($user, $request->committee_key)));
    }

    public function assignTrackingNumber(User $user, GuestRequest $request): bool
    {
        return $request->committee_key === 'cads'
            && $request->status !== GuestRequest::REJECTED
            && $request->tracking_number === null
            && $this->view($user, $request)
            && $user->isMember()
            && $user->belongsToCommittee('cads')
            && $user->isSecretariat();
    }
}
