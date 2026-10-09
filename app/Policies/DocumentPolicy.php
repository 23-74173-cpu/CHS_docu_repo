<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Services\UimContent;

/**
 * Committee-scoped document authorization.
 *
 * - Members see only their own committee's documents + documents shared
 *   with their committee. Unknown/null committee keys see nothing.
 * - Uploads always land in the member's own committee (never from input).
 * - Sharing is limited to the owning committee; recipients can never
 *   re-share, edit, or delete.
 * - Metadata edit/delete: the uploader or an admin.
 * - Admins bypass committee scoping.
 */
class DocumentPolicy
{
    /** Can the user view/download this document at all? */
    public function view(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->committeeCanSee($user, $document);
    }

    /** Can the user upload into the given committee key? */
    public function upload(User $user, ?string $committeeKey = null): bool
    {
        if ($user->isAdmin()) {
            return $committeeKey === null || UimContent::isKnownCommitteeKey($committeeKey);
        }

        if (! $user->isMember()) {
            return false;
        }

        // Members upload into their own committee only; the key must be
        // known or the member has no document access at all (fail closed).
        if (! UimContent::isKnownCommitteeKey($user->committee_key)) {
            return false;
        }

        return $committeeKey === null || $committeeKey === $user->committee_key;
    }

    /** Can the user share this document with other committees? */
    public function share(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isMember()) {
            return false;
        }

        // Only the owning committee shares; recipients never re-share.
        return UimContent::isKnownCommitteeKey($user->committee_key)
            && $document->committee_key === $user->committee_key;
    }

    /** Can the user revoke shares on this document? */
    public function revoke(User $user, Document $document): bool
    {
        return $this->share($user, $document);
    }

    /** Can the user edit metadata (title/description)? */
    public function update(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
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
     * Committee visibility: owned documents + documents shared with the
     * member's committee. Fail closed on unknown/null keys.
     */
    private function committeeCanSee(User $user, Document $document): bool
    {
        if (! $user->isMember()) {
            return false;
        }

        $key = $user->committee_key;
        if (! UimContent::isKnownCommitteeKey($key)) {
            return false;
        }

        if ($document->committee_key === $key) {
            return true;
        }

        return $document->shares()->where('committee_key', $key)->exists();
    }
}
