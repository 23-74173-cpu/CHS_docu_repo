<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\DocumentStatusHistory;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Notifications\DocumentWorkflowUpdated;
use App\Support\CommittedEffect;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Immutable document versions, controlled revisions, and recoverable archives.
 *
 * The documents row is a pointer to the current version. Every upload or
 * revision writes a separate document_versions row and a unique storage key;
 * approved bytes are never overwritten. Shares and guest grants pin the
 * approved version they were created for, so a later revision cannot widen or
 * silently change what an already-authorized recipient downloads.
 */
final class DocumentVersions
{
    /** Create version 1 for a brand-new draft. */
    public static function createInitial(Document $document, User $actor): DocumentVersion
    {
        return DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'original_name' => $document->original_name,
            'stored_path' => $document->stored_path,
            'mime_type' => $document->mime_type,
            'size' => $document->size,
            'hash' => $document->hash,
            'uploaded_by' => $actor->id,
            'revision_note' => 'Initial upload.',
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }

    /**
     * Recover a missing version row from the document record. This is a
     * migration/test fallback; approved_at reflects the document's known
     * status, while the actor is deliberately not reconstructed.
     */
    public static function ensureInitial(Document $document): ?DocumentVersion
    {
        if ($existing = $document->currentVersion()->first()) {
            return $existing;
        }

        try {
            return DocumentVersion::create([
                'document_id' => $document->id,
                'version_number' => 1,
                'original_name' => $document->original_name,
                'stored_path' => $document->stored_path,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'hash' => $document->hash,
                'uploaded_by' => $document->uploaded_by,
                'revision_note' => 'Initial version recovered from the document record; file bytes were not changed.',
                'approved_at' => $document->isApproved() ? ($document->updated_at ?? now()) : null,
                'approved_by' => null,
            ]);
        } catch (QueryException) {
            // A concurrent request may have won the unique (document,
            // version_number) race. Re-read rather than creating a duplicate.
            return $document->currentVersion()->first();
        }
    }

    /**
     * Upload a controlled revision. The new binary becomes the current draft;
     * the previous version and its approval stay intact. No approval is ever
     * carried forward, and the new draft must be submitted explicitly.
     */
    public static function createRevision(User $actor, Document $document, UploadedFile $file, ?string $note = null): Document
    {
        $connection = $document->getConnection();
        if ($connection !== DB::connection()) {
            throw new \LogicException('Revision must use its owning database connection.');
        }
        $pdo = $connection->getPdo();
        $stored = null;

        try {
            return $connection->transaction(function () use ($actor, $document, $file, $note, $connection, &$stored): Document {
                $locked = Document::query()->lockForUpdate()->findOrFail($document->id);
                Gate::forUser($actor)->authorize('revise', $locked);

                $from = $locked->statusEnum();
                if (! in_array($from, [DocumentStatus::Approved, DocumentStatus::Rejected, DocumentStatus::RevisionRequired], true)) {
                    abort(422, 'A revision can be uploaded only after approval, rejection, or a revision request.');
                }

                self::ensureInitial($locked);

                $stored = (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
                if ($file->storeAs('', $stored, 'documents') !== $stored) {
                    throw new \RuntimeException('Revision upload could not be stored.');
                }
                $next = (int) $locked->versions()->max('version_number') + 1;
                $version = DocumentVersion::create([
                    'document_id' => $locked->id,
                    'version_number' => $next,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'stored_path' => $stored,
                    'mime_type' => (string) $file->getMimeType(),
                    'size' => $file->getSize(),
                    'hash' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $actor->id,
                    'revision_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                    'approved_at' => null,
                    'approved_by' => null,
                ]);

                $locked->update([
                    'original_name' => $version->original_name,
                    'stored_path' => $version->stored_path,
                    'mime_type' => $version->mime_type,
                    'size' => $version->size,
                    'hash' => $version->hash,
                    'status' => DocumentStatus::Draft->value,
                ]);

                DocumentStatusHistory::create([
                    'document_id' => $locked->id,
                    'from_status' => $from->value,
                    'to_status' => DocumentStatus::Draft->value,
                    'actor_id' => $actor->id,
                    'feedback' => null,
                    'is_override' => false,
                    'meta' => [
                        'revision' => true,
                        'version_number' => $next,
                        'previous_version_number' => $next - 1,
                        'revision_note' => $version->revision_note,
                    ],
                ]);

                DocumentActivity::create([
                    'document_id' => $locked->id,
                    'user_id' => $actor->id,
                    'action' => DocumentActivity::REVISION_UPLOADED,
                    'meta' => array_filter([
                        'from_status' => $from->value,
                        'version_number' => $next,
                        'previous_version_number' => $next - 1,
                        'revision_note' => $version->revision_note,
                        'size' => $version->size,
                    ]),
                ]);

                if ((int) $locked->uploaded_by !== (int) $actor->id && $locked->uploader) {
                    CommittedEffect::defer($connection, fn () => $locked->uploader->notify(new DocumentWorkflowUpdated(
                        $locked->id,
                        $locked->title,
                        'revision_uploaded',
                        'Version '.$next.' was uploaded and must be submitted for review.'
                    )));
                }

                return $locked->fresh();
            }, 1);
        } catch (\Throwable $exception) {
            if ($stored !== null && self::rollbackConfirmed($connection, $pdo)) {
                try {
                    if (! Storage::disk('documents')->delete($stored)) {
                        throw new \RuntimeException('Revision candidate cleanup failed.');
                    }
                } catch (\Throwable) {
                    throw new ServiceUnavailableHttpException(null,
                        'Revision cleanup needs attention. Reload Documents before trying again.');
                }
            }
            throw $exception;
        }
    }

    /**
     * The transaction body threw, so the same PDO must show a completed
     * rollback before the stored candidate can be deleted. Any uncertainty
     * preserves the bytes for operator reconciliation.
     */
    private static function rollbackConfirmed(Connection $connection, \PDO $pdo): bool
    {
        try {
            return $connection->transactionLevel() === 0 && $connection->getRawPdo() === $pdo && ! $pdo->inTransaction();
        } catch (\Throwable) {
            return false;
        }
    }

    /** Mark the current binary approved; never overwrite an earlier approval. */
    public static function markCurrentApproved(Document $document, User $actor): DocumentVersion
    {
        $version = $document->currentVersion()->first() ?? self::ensureInitial($document);
        if ($version === null) {
            $version = self::ensureInitial($document);
        }

        abort_if($version === null, 500, 'Document has no version to approve.');

        if (! $version->isApproved()) {
            $version->update(['approved_at' => now(), 'approved_by' => $actor->id]);
        }

        return $version->fresh();
    }

    /**
     * Resolve the exact binary a user may download. Owners/admins see the
     * current version; recipients see the approved version pinned to their
     * share, or the latest approved version for legacy shares.
     */
    public static function downloadVersionFor(Document $document, User $user, ?DocumentShare $share = null): ?DocumentVersion
    {
        $current = $document->currentVersion()->first() ?? self::ensureInitial($document);

        if ($user->canBypassCommitteeScope()) {
            return $current;
        }

        if ($user->isExecutiveAdmin() && (int) $document->uploaded_by === (int) $user->id) {
            return $current;
        }

        if ($user->isMember() && $user->belongsToCommittee($document->committee_key)) {
            return $current;
        }

        $share ??= self::activeShareFor($document, $user);
        if ($share !== null && $share->isActive()) {
            return self::approvedVersionForShare($document, $share);
        }

        return null;
    }

    /** A guest grant can only ever download its pinned approved version. */
    public static function approvedVersionForGrant(Document $document, ?DocumentVersion $pinned = null): ?DocumentVersion
    {
        if ($pinned !== null && (int) $pinned->document_id === (int) $document->id && $pinned->isApproved()) {
            return $pinned;
        }

        $version = self::latestApproved($document);

        return $version;
    }

    public static function latestApproved(Document $document): ?DocumentVersion
    {
        $version = $document->latestApprovedVersion()->first();
        if ($version !== null) {
            return $version;
        }

        // Legacy or directly-updated records may have an approved document
        // status without an approved_at timestamp. The document status is
        // authoritative only in that inconsistent case; we deliberately do
        // not write an approval timestamp or actor.
        if ($document->isApproved() && ! $document->versions()->exists()) {
            $current = self::ensureInitial($document);

            return $current;
        }

        return null;
    }

    public static function approvedVersionForShare(Document $document, DocumentShare $share): ?DocumentVersion
    {
        if ($share->document_version_id !== null) {
            $pinned = $share->relationLoaded('version') ? $share->version : $share->version()->first();
            if ($pinned !== null && (int) $pinned->document_id === (int) $document->id && $pinned->isApproved()) {
                return $pinned;
            }

            return null;
        }

        $version = self::latestApproved($document);

        return $version;
    }

    /** Archive: hide the document but keep bytes, versions, shares, and history. */
    public static function archive(User $actor, Document $document, ?string $reason = null): void
    {
        DB::transaction(function () use ($actor, $document, $reason): void {
            $locked = Document::query()->lockForUpdate()->findOrFail($document->id);
            Gate::forUser($actor)->authorize('delete', $locked);

            $locked->forceFill([
                'archived_by' => $actor->id,
                'archive_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            ])->save();

            DocumentActivity::create([
                'document_id' => $locked->id,
                'user_id' => $actor->id,
                'action' => DocumentActivity::ARCHIVED,
                'meta' => array_filter([
                    'title' => $locked->title,
                    'reason' => $locked->archive_reason,
                    'versions' => $locked->versions()->count(),
                ]),
            ]);

            $locked->delete();
        });
    }

    /**
     * Restore an archived document without recreating or regranting access.
     * Shares that were revoked while archived stay revoked.
     */
    public static function restore(User $actor, Document $document): Document
    {
        return DB::transaction(function () use ($actor, $document): Document {
            $locked = Document::withTrashed()->lockForUpdate()->findOrFail($document->id);
            Gate::forUser($actor)->authorize('restore', $locked);
            abort_unless($locked->trashed(), 422, 'This document is not archived.');

            $reason = $locked->archive_reason;
            $locked->forceFill(['archived_by' => null, 'archive_reason' => null])->save();
            $locked->restore();

            DocumentActivity::create([
                'document_id' => $locked->id,
                'user_id' => $actor->id,
                'action' => DocumentActivity::RESTORED,
                'meta' => array_filter(['title' => $locked->title, 'previous_reason' => $reason]),
            ]);

            return $locked->fresh();
        });
    }

    private static function activeShareFor(Document $document, User $user): ?DocumentShare
    {
        $query = $document->shares()->active()->with('version');

        if ($user->isExecutiveAdmin()) {
            return $query->where('recipient_user_id', $user->id)->first();
        }

        $keys = $user->committeeKeys();

        return $keys === [] ? null : $query->whereIn('committee_key', $keys)->first();
    }
}
