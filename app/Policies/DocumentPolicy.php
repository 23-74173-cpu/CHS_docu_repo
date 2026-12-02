<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\DocumentWorkflow;
use App\Services\DocumentVersions;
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

        if ($document->trashed()) {
            return false;
        }

        if ($user->isExecutiveAdmin()) {
            return (int) $document->uploaded_by === (int) $user->id
                || $document->shares()->active()->where('recipient_user_id', $user->id)->exists();
        }

        return $this->committeeCanSee($user, $document);
    }

    /**
     * Download is narrower than metadata view: a shared recipient may only
     * receive an approved version, never a pending revision.
     */
    public function download(User $user, Document $document): bool
    {
        if (! $this->view($user, $document)) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if ($user->isExecutiveAdmin() && (int) $document->uploaded_by === (int) $user->id) {
            return true;
        }

        if ($user->isExecutiveAdmin()) {
            $share = $document->shares()
                ->active()
                ->where('recipient_user_id', $user->id)
                ->first();

            if ($share !== null) {
                if ($share->document_version_id !== null && ! $document->restricted) {
                    return DocumentVersions::approvedVersionForShare($document, $share)?->isApproved() === true;
                }

                return DocumentVersions::latestApproved($document) !== null;
            }
        }

        if ($user->isMember() && $user->belongsToCommittee($document->committee_key)) {
            return true;
        }

        return $this->hasApprovedShare($user, $document);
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
     * Only approved documents can be shared externally.
     */
    public function share(User $user, Document $document): bool
    {
        return $document->isApproved() && $user->canBypassCommitteeScope();
    }

    /**
     * Offer a document to another committee (member flow). The document must
     * be approved and owned by the actor's committee; restricted files stay
     * admin-only. Mirrors the checks in DocumentRequests::createOffer.
     */
    public function offer(User $user, Document $document): bool
    {
        return $document->isApproved()
            && ! $document->restricted
            && $user->isMember()
            && $user->belongsToCommittee($document->committee_key);
    }

    /** An authorized Project Head submits a draft and selects its Committee Member reviewer. */
    public function submit(User $user, Document $document): bool
    {
        $status = $document->statusEnum();

        if ($status !== DocumentStatus::Draft && $status !== DocumentStatus::RevisionRequired) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        return $user->isMember()
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $document->committee_key);
    }

    /** Project Head review step: forward to approval or return for revision. */
    public function review(User $user, Document $document): bool
    {
        if ($document->statusEnum() !== DocumentStatus::PendingReview) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        $workflowMeta = DocumentWorkflow::workflowContext($document);
        if (($workflowMeta['workflow'] ?? null) === DocumentWorkflow::THREE_STAGE_WORKFLOW) {
            return $user->isMember()
                && (int) ($workflowMeta['assigned_reviewer_id'] ?? 0) === (int) $user->id
                && (int) ($workflowMeta['submitted_by'] ?? 0) !== (int) $user->id
                && (int) $document->uploaded_by !== (int) $user->id
                && CommitteeWorkflowAuthorities::isEligibleCommitteeMemberReviewer($user, $document->committee_key);
        }

        return $user->isMember()
            && (int) $document->uploaded_by !== (int) $user->id
            && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $document->committee_key);
    }

    /** Facilitating Officer decision step: approve, send back, or reject. */
    public function decide(User $user, Document $document): bool
    {
        if ($document->statusEnum() !== DocumentStatus::PendingApproval) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if (! $user->isMember() || (int) $document->uploaded_by === (int) $user->id
            || ! CommitteeWorkflowAuthorities::isEligibleApprover($user, $document->committee_key)) {
            return false;
        }

        $workflowMeta = DocumentWorkflow::workflowContext($document);

        return ($workflowMeta['workflow'] ?? null) !== DocumentWorkflow::THREE_STAGE_WORKFLOW
            || ! in_array((int) $user->id, [
                (int) ($workflowMeta['submitted_by'] ?? 0),
                (int) ($workflowMeta['assigned_reviewer_id'] ?? 0),
            ], true);
    }

    /** Adviser emergency override of any non-terminal workflow state. */
    public function override(User $user, Document $document): bool
    {
        return $user->isSuperAdmin() && ! $document->isTerminal();
    }

    /**
     * Controlled revision: upload a new binary without overwriting the
     * approved one. Pending documents cannot be revised; the uploader or an
     * administrator must act through the workflow first.
     */
    public function revise(User $user, Document $document): bool
    {
        if ($document->trashed() || ! in_array($document->statusEnum(), [DocumentStatus::Approved, DocumentStatus::Rejected, DocumentStatus::RevisionRequired], true)) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        return $user->isMember()
            && $user->belongsToCommittee($document->committee_key)
            && (int) $document->uploaded_by === (int) $user->id;
    }

    /** Restore an archived document without creating any new grants. */
    public function restore(User $user, Document $document): bool
    {
        if (! $document->trashed()) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        return $user->isMember()
            && $user->belongsToCommittee($document->committee_key)
            && (int) $document->uploaded_by === (int) $user->id;
    }

    /**
     * Version-level download check. Recipients can see only approved
     * versions; owners and administrators can inspect the current draft too.
     */
    public function viewVersion(User $user, Document $document, DocumentVersion $version): bool
    {
        if ((int) $version->document_id !== (int) $document->id || ! $this->view($user, $document)) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        if ($user->isExecutiveAdmin() && (int) $document->uploaded_by === (int) $user->id) {
            return true;
        }

        if ($user->isMember() && $user->belongsToCommittee($document->committee_key)) {
            return true;
        }

        return $version->isApproved() && $this->hasApprovedShare($user, $document, $version);
    }

    /** Create a new draft from a rejected document (uploader, same committee). */
    public function copyFromRejected(User $user, Document $document): bool
    {
        if ($document->statusEnum() !== DocumentStatus::Rejected) {
            return false;
        }

        if ($user->canBypassCommitteeScope()) {
            return true;
        }

        return $user->isMember()
            && $user->belongsToCommittee($document->committee_key)
            && (int) $document->uploaded_by === (int) $user->id;
    }

    /** Awaiting-my-action queue: eligible reviewer/approver for the current stage. */
    public function hasQueuedAction(User $user, Document $document): bool
    {
        if ($user->canBypassCommitteeScope()) {
            return false;
        }

        if (! $user->isMember() || (int) $document->uploaded_by === (int) $user->id) {
            return false;
        }

        return ($document->statusEnum() === DocumentStatus::PendingReview
                && CommitteeWorkflowAuthorities::isEligibleReviewer($user, $document->committee_key))
            || ($document->statusEnum() === DocumentStatus::PendingApproval
                && CommitteeWorkflowAuthorities::isEligibleApprover($user, $document->committee_key));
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

        if ($document->trashed() || ! $this->committeeCanSee($user, $document)) {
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

    private function hasApprovedShare(User $user, Document $document, ?DocumentVersion $version = null): bool
    {
        if (! $user->isMember() || $user->committeeKeys() === []) {
            return false;
        }

        $shares = $document->shares()->active()->whereIn('committee_key', $user->committeeKeys());
        if ($version !== null) {
            $shares->where('document_version_id', $version->id);
        } else {
            $shares->where(function ($query): void {
                $query->whereNull('document_version_id')
                    ->orWhereHas('version', fn ($versionQuery) => $versionQuery->whereNotNull('approved_at'));
            });
        }

        $share = $shares->first();

        return $share !== null
            && DocumentVersions::approvedVersionForShare($document, $share)?->isApproved() === true;
    }
}
