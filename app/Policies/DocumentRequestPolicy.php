<?php

namespace App\Policies;

use App\Models\DocumentRequest;
use App\Models\User;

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
            return (int) $request->created_by === (int) $user->id
                || (int) $request->decided_by === (int) $user->id;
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
        if (! $request->isPending()) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if (! $user->isMember() || $user->committeeKeys() === []) {
            return false;
        }

        if ((int) $request->created_by === (int) $user->id) {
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
