<?php

namespace App\Policies;

use App\Models\CommitteeRequest;
use App\Models\User;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeWorkflowAuthorities;

class CommitteeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->isMember() && $user->committeeKeys() !== []);
    }

    public function linkFulfillment(User $user, CommitteeRequest $request): bool
    {
        return $user->canManageSensitiveAdministration() || ($user->isMember() && $user->belongsToCommittee($request->committee_key)
            && CommitteeContext::current(request(), $user) === $request->committee_key);
    }

    public function view(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $user->canBypassCommitteeScope()
            || ($user->isExecutiveAdmin() && ((int) $committeeRequest->assigned_to === (int) $user->id
                || (int) $committeeRequest->created_by === (int) $user->id
                || (int) $committeeRequest->decided_by === (int) $user->id))
            || ($user->isMember() && ((int) $committeeRequest->created_by === (int) $user->id
                || $user->belongsToCommittee($committeeRequest->committee_key)));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || ($user->isMember() && $user->committeeKeys() !== []);
    }

    public function submitForReview(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isInStage(CommitteeRequest::STAGE_DRAFT)
            && $committeeRequest->source === CommitteeRequest::SOURCE_INTERNAL
            && $user->isMember()
            && $user->belongsToCommittee($committeeRequest->committee_key)
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committeeRequest->committee_key);
    }

    public function update(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $this->view($user, $committeeRequest) && $committeeRequest->isPending();
    }

    public function editDraft(User $user, CommitteeRequest $committeeRequest): bool
    {
        return ($user->isMember() || $user->isAdmin())
            && (int) $committeeRequest->created_by === (int) $user->id
            && $committeeRequest->isEditableDraft()
            && CommitteeRegistry::submissionEnabled($committeeRequest->committee_key)
            && CommitteeRegistry::kind($committeeRequest->committee_key) === $committeeRequest->kind;
    }

    public function delete(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $user->canBypassCommitteeScope() || ((int) $committeeRequest->created_by === (int) $user->id && $committeeRequest->isPending());
    }

    public function decide(User $user, CommitteeRequest $committeeRequest): bool
    {
        return false;
    }

    public function startReview(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isInStage(CommitteeRequest::STAGE_SUBMITTED)
            && $user->isMember()
            && (int) $committeeRequest->created_by !== (int) $user->id
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committeeRequest->committee_key);
    }

    public function completeReview(User $user, CommitteeRequest $committeeRequest): bool
    {
        if ($committeeRequest->isInStage(CommitteeRequest::STAGE_COMMITTEE_REVIEW)) {
            return $committeeRequest->source === CommitteeRequest::SOURCE_INTERNAL
                && $user->isMember()
                && (int) $committeeRequest->assigned_to === (int) $user->id
                && (int) $committeeRequest->created_by !== (int) $user->id
                && $committeeRequest->projectHeadSubmitterId() !== (int) $user->id
                && CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $committeeRequest->committee_key);
        }

        return $committeeRequest->isInStage(CommitteeRequest::STAGE_REVIEW)
            && $user->isMember()
            && (int) $committeeRequest->assigned_to === (int) $user->id
            && (int) $committeeRequest->created_by !== (int) $user->id
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $committeeRequest->committee_key);
    }

    public function approve(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isInStage(CommitteeRequest::STAGE_APPROVAL)
            && CommitteeWorkflowAuthorities::isEligibleApproverForAssignment($user, $committeeRequest->committee_key, $committeeRequest->approval_assignment_id)
            && (int) $committeeRequest->approval_assignee_id === (int) $user->id
            && (int) $committeeRequest->created_by !== (int) $user->id
            && (int) $committeeRequest->reviewed_by !== (int) $user->id
            && $committeeRequest->projectHeadSubmitterId() !== (int) $user->id;
    }

    public function decline(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $this->approve($user, $committeeRequest);
    }

    public function cancel(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isPending()
            && ((int) $committeeRequest->created_by === (int) $user->id || $user->isSuperAdmin());
    }

    public function assignReviewer(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isPending()
            && $user->isSuperAdmin();
    }

    public function emergencyOverride(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isPending() && $user->isSuperAdmin();
    }

    public function reassignApproval(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isInStage(CommitteeRequest::STAGE_APPROVAL) && $user->isSuperAdmin();
    }

    public function updateRemarks(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->committee_key === 'cads'
            && ($user->canBypassCommitteeScope() || $user->isSecretariatFor('cads'));
    }

    public function manageWorkflow(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isOpenForWorkflow()
            && ($user->canBypassCommitteeScope() || ($user->isExecutiveAdmin() && (int) $committeeRequest->assigned_to === (int) $user->id) || ($user->isMember() && $user->belongsToCommittee($committeeRequest->committee_key)));
    }

    public function comment(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isOpenForWorkflow() && $this->view($user, $committeeRequest);
    }

    public function requestClarification(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->isPending()
            && ((int) $committeeRequest->created_by === (int) $user->id
                || $this->completeReview($user, $committeeRequest)
                || ($committeeRequest->isInStage(CommitteeRequest::STAGE_APPROVAL)
                    && (int) $committeeRequest->approval_assignee_id === (int) $user->id
                    && CommitteeWorkflowAuthorities::isEligibleApprover($user, $committeeRequest->committee_key))
                || $user->isSuperAdmin());
    }

    public function complete(User $user, CommitteeRequest $committeeRequest): bool
    {
        return $committeeRequest->status === CommitteeRequest::STATUS_APPROVED
            && $committeeRequest->completed_at === null
            && ($user->canBypassCommitteeScope() || ($user->isExecutiveAdmin() && (int) $committeeRequest->assigned_to === (int) $user->id) || ($user->isMember() && $user->belongsToCommittee($committeeRequest->committee_key)));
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
