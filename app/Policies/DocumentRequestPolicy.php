<?php

namespace App\Policies;

use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use App\Services\CommitteeContext;

/**
 * Access-request / offer authorization.
 *
 * - Viewing is limited to members of either involved committee + admins.
 *   Anything else must 404 (callers scope with visibleTo first).
 * - ANY member of the TARGET committee may decide; admins may override.
 * - The creator may only cancel while pending — never decide.
 */
class DocumentRequestPolicy
{
    /** Can the user see this request at all? */
    public function view(User $user, DocumentRequest $request): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if ($user->isExecutiveAdmin()) {
            return true;
        }

        if (! $user->isMember() || $user->committeeKeys() === []) {
            return false;
        }

        return in_array($request->from_committee_key, $user->committeeKeys(), true)
            || in_array($request->to_committee_key, $user->committeeKeys(), true);
    }

    /** Can the user file an access request? Any member with a committee. */
    public function createRequest(User $user): bool
    {
        return $user->isMember() && $user->committeeKeys() !== [];
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function acknowledge(User $user, DocumentRequest $request): bool
    {
        return $user->isMember() && $request->status === DocumentRequest::STATUS_APPROVED
            && ($request->isOffer() || (int) $request->decided_by !== (int) $user->id)
            && $user->belongsToCommittee($request->receivingCommittee())
            && CommitteeContext::current(request(), $user) === $request->receivingCommittee();
    }

    public function prepare(User $user, DocumentRequest $request): bool
    {
        return ! $request->isOffer() && $this->decide($user, $request) && $user->isMember()
            && CommitteeContext::current(request(), $user) === $request->to_committee_key;
    }

    public function comment(User $user, DocumentRequest $request): bool
    {
        return ! $user->isExecutiveAdmin() && $this->view($user, $request);
    }

    public function recover(User $user, DocumentRequest $request): bool
    {
        return $user->canManageSensitiveAdministration() && $request->fulfilled_at === null && $request->delivered_at === null
            && in_array($request->status, ['pending', 'declined', 'cancelled'], true);
    }

    public function manageGrant(User $user, DocumentRequest $request, DocumentShare $share): bool
    {
        return ! $request->isOffer() && $share->source === 'committee_request'
            && (int) $share->request_id === (int) $request->id && $share->committee_key === $request->receivingCommittee()
            && $share->document && ! $share->document->restricted && $share->document->isApproved()
            && $share->document->committee_key === $request->to_committee_key
            && ($user->canManageSensitiveAdministration() || ($user->isMember()
                && $user->belongsToCommittee($request->to_committee_key)
                && CommitteeContext::current(request(), $user) === $request->to_committee_key));
    }

    /** Can the user propose an offer? Same bar; document checks live in the service. */
    public function createOffer(User $user): bool
    {
        return $this->createRequest($user);
    }

    /**
     * Can the user approve/decline? Any member of the TARGET committee,
     * or an admin override. The creator can never decide their own row,
     * even if committees changed underneath them.
     */
    public function decide(User $user, DocumentRequest $request): bool
    {
        if (! $request->isPending() || (int) $request->created_by === (int) $user->id) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if (! $user->isMember() || $user->committeeKeys() === []) {
            return false;
        }

        return in_array($request->to_committee_key, $user->committeeKeys(), true);
    }

    /** Can the user cancel? The creator while pending, or an admin. */
    public function cancel(User $user, DocumentRequest $request): bool
    {
        if (! $request->isPending()) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        return $user->isMember() && (int) $request->created_by === (int) $user->id;
    }
}
