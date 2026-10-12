<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Services\UimContent;

/**
 * Committee-scoped document authorization.
 *
 * - Members see only their own committee's documents + documents with an
 *   ACTIVE share for their committee. Expired shares grant nothing.
 *   Unknown/null committee keys see nothing.
 * - Uploads always land in the member's own committee (never from input).
 * - Direct committee-to-committee sharing is admin-only (Admin Send).
 *   Members share exclusively through approved requests / accepted offers.
 * - Metadata edit/delete: the uploader or an admin.
 * - Admins bypass committee scoping.
 */
class DocumentPolicy
{
    /** Can the user view/download this document at all? */
    public function view(User $user, Document $document): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if ($user->isExecutiveAdmin()) {
            return (int) $document->uploaded_by === (int) $user->id
                || $document->shares()->active()->where('recipient_user_id', $user->id)->exists();
        }

        return $this->committeeCanSee($user, $document);
    }

    /** Can the user upload into the given committee key? */
    public function upload(User $user, ?string $committeeKey = null): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return $committeeKey === null || UimContent::isKnownCommitteeKey($committeeKey);
        }

        if (! $user->isMember()) {
            return false;
        }

        // Members upload into their own committee only; the key must be
        // known or the member has no document access at all (fail closed).
        if ($user->committeeKeys() === []) {
            return false;
        }

        return $committeeKey === null || $user->belongsToCommittee($committeeKey);
    }

    /**
     * Direct sharing (Admin Send). Members always get false: committee
     * sharing happens only via approved requests / accepted offers.
     */
    public function share(User $user, Document $document): bool
    {
        return $user->canBypassCommitteeScope();
    }

    /** Revoking or extending a share: admin-only, same as sharing. */
    public function revoke(User $user, Document $document): bool
    {
        return $user->canBypassCommitteeScope();
    }

    /** Can the user edit metadata (title/description)? */
    public function update(User $user, Document $document): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if (! $this->committeeCanSee($user, $document)) {
            return false;
        }

        return (int) $document->uploaded_by === (int) $user->id;
    }

    /** Can the user delete this document? */
    public function delete(User $user, Document $document): bool
    {
        return $this->update($user, $document);
    }

    /**
     * Committee visibility: owned documents + ACTIVE shares only.
     * Fail closed on unknown/null keys.
     */
    private function committeeCanSee(User $user, Document $document): bool
    {
        if (! $user->isMember()) {
            return false;
        }

        $keys = $user->committeeKeys();
        if ($keys === []) {
            return false;
        }

        if (in_array($document->committee_key, $keys, true)) {
            return true;
        }

        return $document->shares()->active()->whereIn('committee_key', $keys)->exists();
    }
}
