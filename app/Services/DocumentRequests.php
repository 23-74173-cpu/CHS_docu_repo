<?php

namespace App\Services;

use App\Exceptions\DocumentTransitionException;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use App\Notifications\OfferReceived;
use App\Notifications\RequestDecided;
use App\Notifications\RequestReceived;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * Cross-committee access flows. Every share created here carries a source
 * and an expiry; direct member-to-committee sharing no longer exists.
 *
 * All deciding operations run in a transaction and record activities.
 * Notifications are dispatched by callers (Phase 4), not here.
 */
class DocumentRequests
{
    /** File a new access request from the user's own committee. */
    public static function createRequest(User $user, array $data): DocumentRequest
    {
        $fromCommittee = CommitteeContext::current(request(), $user);
        abort_unless($fromCommittee !== null, 403);

        $request = DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST,
            'type' => $data['type'] ?? DocumentRequest::TYPE_DOCUMENT_ACCESS,
            'requested_item' => $data['requested_item'] ?? null,
            'from_committee_key' => $fromCommittee,
            'to_committee_key' => $data['to_committee_key'],
            'created_by' => $user->id,
            'subject' => $data['subject'],
            'purpose' => $data['purpose'],
            'reference_no' => $data['reference_no'] ?? null,
            'status' => DocumentRequest::STATUS_PENDING,
        ]);

        DocumentActivity::create([
            'document_id' => null,
            'user_id' => $user->id,
            'action' => DocumentActivity::REQUESTED,
            'meta' => ['request_id' => $request->id, 'to' => $request->to_committee_key],
        ]);

        self::notifyCommittee(
            $request->to_committee_key,
            new RequestReceived($request->id, self::abbr($request->from_committee_key), $request->subject, $request->requestedItemLabel())
        );

        return $request;
    }

    /** Offer one of the user's own committee documents to another committee. */
    public static function createOffer(User $user, Document $document, array $data): DocumentRequest
    {
        $fromCommittee = CommitteeContext::current(request(), $user);
        abort_unless($fromCommittee !== null && $document->committee_key === $fromCommittee, 403);
        abort_if($document->restricted, 403, 'Restricted documents cannot be offered.');
        abort_unless($document->isApproved(), 422, 'Only approved documents can be offered.');
        abort_unless($user->can('offer', $document), 403);

        $request = DocumentRequest::create([
            'kind' => DocumentRequest::KIND_OFFER,
            'type' => 'document_access',
            'from_committee_key' => $fromCommittee,
            'to_committee_key' => $data['to_committee_key'],
            'created_by' => $user->id,
            'subject' => $data['subject'] ?? $document->title,
            'purpose' => $data['note'] ?? '',
            'reference_no' => $data['reference_no'] ?? null,
            'document_id' => $document->id,
            'status' => DocumentRequest::STATUS_PENDING,
        ]);

        DocumentActivity::create([
            'document_id' => $document->id,
            'user_id' => $user->id,
            'action' => DocumentActivity::REQUESTED,
            'meta' => ['request_id' => $request->id, 'to' => $request->to_committee_key],
        ]);

        self::notifyCommittee(
            $request->to_committee_key,
            new OfferReceived($request->id, self::abbr($request->from_committee_key))
        );

        return $request;
    }

    /**
     * Approve a pending request with documents from the decider's side.
     * Members pick from their OWN committee; admins pick from the request's
     * target (owning) committee. Restricted documents need an admin.
     *
     * @param  array<int>  $documentIds
     */
    public static function approve(User $decider, DocumentRequest $request, array $documentIds, ?string $note = null): DocumentRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($decider, $requestId, $documentIds, $note) {
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'This request is no longer pending.');

            $owningKey = $request->to_committee_key;
            abort_unless($decider->isAdmin() || $decider->belongsToCommittee($owningKey), 403);

            $documents = Document::whereIn('id', $documentIds)->lockForUpdate()->get();
            abort_if($documents->isEmpty(), 422, 'Choose at least one document.');

            foreach ($documents as $doc) {
                abort_unless($doc->committee_key === $owningKey, 403);
                // Restricted documents move only through Admin Send, never
                // through request approval — not even as an admin override.
                abort_if($doc->restricted, 403, 'Restricted documents can only be sent by an admin.');
                // Reviewers can only select approved documents owned by their
                // own committee.
                abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');
            }

            $request->update([
                'status' => DocumentRequest::STATUS_APPROVED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            $alreadyShared = 0;
            foreach ($documents as $doc) {
                // Same sharing service as Admin Send: duplicate-grant
                // protection is shared. If the recipient already has active
                // access, do not create a second grant; the request still
                // completes and the reviewer is told via alreadySharedCount.
                $locked = Document::query()->lockForUpdate()->findOrFail($doc->id);
                if (self::hasActiveCommitteeShare($locked, $request->from_committee_key)) {
                    $alreadyShared++;
                    DocumentActivity::create([
                        'document_id' => $locked->id,
                        'user_id' => $decider->id,
                        'action' => DocumentActivity::SHARED,
                        'meta' => ['to' => $request->from_committee_key, 'request_id' => $request->id, 'duplicate_skipped' => true],
                    ]);

                    continue;
                }
                self::grantShare($locked, $request->from_committee_key, $decider->id, [
                    'source' => DocumentShare::SOURCE_REQUEST,
                    'request_id' => $request->id,
                    'expires_at' => now()->addDays((int) config('documents.share_expiry_days', 7)),
                ]);
                DocumentActivity::create([
                    'document_id' => $locked->id,
                    'user_id' => $decider->id,
                    'action' => DocumentActivity::SHARED,
                    'meta' => ['to' => $request->from_committee_key, 'request_id' => $request->id],
                ]);
            }

            DocumentActivity::create([
                'document_id' => null,
                'user_id' => $decider->id,
                'action' => DocumentActivity::APPROVED,
                'meta' => ['request_id' => $request->id, 'documents' => $documents->pluck('id')->all()],
            ]);

            self::notifyCreator($request, new RequestDecided(
                $request->id, $request->subject, 'approved', $note, $documents->count() - $alreadyShared, $request->requestedItemLabel()
            ));

            $result = $request->fresh();
            $result->alreadySharedCount = $alreadyShared;

            return $result;
        });
    }

    /** Accept an offer: share the offered document with the target committee. */
    public static function acceptOffer(User $decider, DocumentRequest $request, ?string $note = null): DocumentRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($decider, $requestId, $note) {
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending() && $request->isOffer() && $request->document_id, 409);
            abort_unless($decider->isAdmin() || $decider->belongsToCommittee($request->to_committee_key), 403);

            $doc = Document::query()->lockForUpdate()->findOrFail($request->document_id);
            abort_unless($doc->committee_key === $request->from_committee_key, 409, 'The offered document moved.');
            abort_if($doc->restricted, 403, 'Restricted documents can only be sent by an admin.');
            abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');

            $request->update([
                'status' => DocumentRequest::STATUS_APPROVED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            $alreadyShared = self::hasActiveCommitteeShare($doc, $request->to_committee_key);
            if (! $alreadyShared) {
                self::grantShare($doc, $request->to_committee_key, $decider->id, [
                    'source' => DocumentShare::SOURCE_OFFER,
                    'request_id' => $request->id,
                    'expires_at' => now()->addDays((int) config('documents.share_expiry_days', 7)),
                ]);
            }
            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $decider->id,
                'action' => DocumentActivity::SHARED,
                'meta' => array_filter(['to' => $request->to_committee_key, 'request_id' => $request->id, 'duplicate_skipped' => $alreadyShared ?: null]),
            ]);
            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $decider->id,
                'action' => DocumentActivity::APPROVED,
                'meta' => ['request_id' => $request->id],
            ]);

            self::notifyCreator($request, new RequestDecided(
                $request->id, $request->subject, 'approved', $note, $alreadyShared ? 0 : 1, $request->requestedItemLabel()
            ));

            $result = $request->fresh();
            $result->alreadySharedCount = $alreadyShared ? 1 : 0;

            return $result;
        });
    }

    /** Decline: neutral outcome, no share. A reason is required. Nothing is revealed. */
    public static function decline(User $decider, DocumentRequest $request, ?string $note = null): DocumentRequest
    {
        abort_if($note === null || trim($note) === '', 422, 'A reason is required to decline.');

        $requestId = $request->getKey();

        return DB::transaction(function () use ($decider, $requestId, $note) {
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'This request is no longer pending.');

            $request->update([
                'status' => DocumentRequest::STATUS_DECLINED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            DocumentActivity::create([
                'document_id' => $request->document_id,
                'user_id' => $decider->id,
                'action' => DocumentActivity::DECLINED,
                'meta' => ['request_id' => $request->id],
            ]);

            self::notifyCreator($request, new RequestDecided(
                $request->id, $request->subject, 'declined', $note, 0, $request->requestedItemLabel()
            ));

            return $request->fresh();
        });
    }

    /** Cancel: creator (or admin) while pending. */
    public static function cancel(User $user, DocumentRequest $request): DocumentRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($user, $requestId) {
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'This request is no longer pending.');

            $request->update(['status' => DocumentRequest::STATUS_CANCELLED]);

            DocumentActivity::create([
                'document_id' => $request->document_id,
                'user_id' => $user->id,
                'action' => DocumentActivity::CANCELLED,
                'meta' => ['request_id' => $request->id],
            ]);

            return $request->fresh();
        });
    }

    public static function hasActiveCommitteeShare(Document $doc, string $committeeKey): bool
    {
        return $doc->shares()->active()->where('committee_key', $committeeKey)->exists();
    }

    public static function hasActiveUserShare(Document $doc, User $recipient): bool
    {
        return $doc->shares()->active()->where('recipient_user_id', $recipient->id)->exists();
    }

    /**
     * Share one document with several committees atomically. Only approved
     * documents may be shared. Every recipient is validated against current
     * DB state inside a transaction with a document lock; already-active
     * recipients are rejected with a 422 naming the committee. Expired or
     * previously revoked recipients are selectable again: the old row keeps
     * its history via the activity log and a new active grant is created
     * (reactivating the refreshed row, whichever the unique pair allows).
     *
     * MySQL note: the driver has no partial unique indexes, so the
     * application lock plus this check is the guard. The unique
     * (document, committee) pair additionally prevents duplicate rows.
     *
     * @param  array<int, string>  $committeeKeys
     * @return array{granted: array<int, string>, skipped: array<int, string>}
     */
    public static function shareToCommittees(Document $doc, array $committeeKeys, ?int $sharedBy, array $attrs): array
    {
        abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');

        $documentId = $doc->getKey();

        return DB::transaction(function () use ($documentId, $committeeKeys, $sharedBy, $attrs): array {
            $locked = Document::query()->lockForUpdate()->findOrFail($documentId);
            abort_unless($locked->isApproved(), 422, 'Only approved documents can be shared.');

            $granted = [];
            $skipped = [];
            foreach (array_values(array_unique($committeeKeys)) as $committeeKey) {
                if ($locked->shares()->active()->where('committee_key', $committeeKey)->exists()) {
                    $skipped[] = $committeeKey;

                    continue;
                }
                self::grantShare($locked, $committeeKey, $sharedBy, $attrs);
                $granted[] = $committeeKey;
            }

            if ($skipped !== []) {
                $names = collect($skipped)->map(fn (string $key): string => self::abbr($key))->join(', ');
                throw new DocumentTransitionException('Already shared with '.$names.'; no duplicate grant was created.');
            }

            return ['granted' => $granted, 'skipped' => $skipped];
        }, attempts: 3);
    }

    /**
     * Share one document with executive users atomically (same guards as committees).
     *
     * @param  array<int, User>  $recipients
     * @return array{granted: array<int, int>, skipped: array<int, int>}
     */
    public static function shareToUsers(Document $doc, array $recipients, ?int $sharedBy, array $attrs): array
    {
        abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');

        $documentId = $doc->getKey();

        return DB::transaction(function () use ($documentId, $recipients, $sharedBy, $attrs): array {
            $locked = Document::query()->lockForUpdate()->findOrFail($documentId);
            abort_unless($locked->isApproved(), 422, 'Only approved documents can be shared.');

            $granted = [];
            $skipped = [];
            foreach ($recipients as $recipient) {
                if ($locked->shares()->active()->where('recipient_user_id', $recipient->id)->exists()) {
                    $skipped[] = $recipient->id;

                    continue;
                }
                self::grantUserShare($locked, $recipient, $sharedBy, $attrs);
                $granted[] = $recipient->id;
            }

            if ($skipped !== []) {
                throw new DocumentTransitionException('One or more selected executives already have active access; no duplicate grant was created.');
            }

            return ['granted' => $granted, 'skipped' => $skipped];
        }, attempts: 3);
    }

    /**
     * Create the share, or refresh an existing (even expired) row.
     * Already-active recipients are rejected with a 422 naming the committee
     * instead of silently refreshing. The unique (document, committee) pair
     * must never 500 on re-grant.
     */
    public static function grantShare(Document $doc, string $committeeKey, ?int $sharedBy, array $attrs): DocumentShare
    {
        abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');

        $existing = DocumentShare::query()
            ->where('document_id', $doc->id)
            ->where('committee_key', $committeeKey)
            ->first();

        if ($existing && $existing->isActive()) {
            throw new DocumentTransitionException('Already shared with '.self::abbr($committeeKey).'; no duplicate grant was created.');
        }

        $share = $existing ?? new DocumentShare([
            'document_id' => $doc->id,
            'committee_key' => $committeeKey,
        ]);
        $share->committee_key = $committeeKey;
        $share->shared_by = $sharedBy;
        $share->recipient_user_id = null;
        $share->note = $attrs['note'] ?? $share->note;
        $share->source = $attrs['source'] ?? DocumentShare::SOURCE_ADMIN;
        $share->request_id = $attrs['request_id'] ?? null;
        $share->expires_at = $attrs['expires_at'] ?? null;
        $share->save();

        return $share;
    }

    public static function grantUserShare(Document $doc, User $recipient, ?int $sharedBy, array $attrs): DocumentShare
    {
        abort_unless($recipient->isExecutiveAdmin(), 422, 'Direct document access is limited to executive accounts.');
        abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');

        $existing = DocumentShare::query()
            ->where('document_id', $doc->id)
            ->where('recipient_user_id', $recipient->id)
            ->first();

        if ($existing && $existing->isActive()) {
            throw new DocumentTransitionException('This executive already has active access; no duplicate grant was created.');
        }

        $share = $existing ?? new DocumentShare([
            'document_id' => $doc->id,
            'recipient_user_id' => $recipient->id,
        ]);
        $share->committee_key = null;
        $share->recipient_user_id = $recipient->id;
        $share->shared_by = $sharedBy;
        $share->note = $attrs['note'] ?? $share->note;
        $share->source = $attrs['source'] ?? DocumentShare::SOURCE_ADMIN;
        $share->request_id = $attrs['request_id'] ?? null;
        $share->expires_at = $attrs['expires_at'] ?? null;
        $share->save();

        return $share;
    }

    public static function defaultExpiry(): \DateTimeInterface
    {
        return now()->addDays((int) config('documents.share_expiry_days', 7));
    }

    /** Notify every member account of a committee (admins excluded). */
    public static function notifyCommittee(string $committeeKey, Notification $notification): void
    {
        User::where('role', User::ROLE_MEMBER)
            ->where(function ($query) use ($committeeKey): void {
                $query->whereHas('activeCommitteeAssignments', fn ($assignments) => $assignments->where('committee_key', $committeeKey))
                    ->orWhere(function ($legacy) use ($committeeKey): void {
                        $legacy->where('committee_key', $committeeKey)
                            ->whereDoesntHave('committeeAssignments');
                    });
            })
            ->chunkById(100, function ($members) use ($notification): void {
                foreach ($members as $member) {
                    $member->notify(clone $notification);
                }
            });
    }

    /** Notify the row's creator, if their account still exists. */
    protected static function notifyCreator(DocumentRequest $request, Notification $notification): void
    {
        $creator = $request->creator;
        if ($creator) {
            $creator->notify($notification);
        }
    }

    protected static function abbr(string $key): string
    {
        return config('committees.operational.'.$key.'.abbr', $key);
    }
}
