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
use App\Support\CommittedEffect;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Notification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Cross-committee access flows. Every share created here carries a source
 * and an expiry; direct member-to-committee sharing no longer exists.
 *
 * All deciding operations run in a transaction and record activities.
 * Database notifications follow the owning transition; external delivery
 * remains a separate guest workflow.
 */
class DocumentRequests
{
    /** File a new access request from the user's own committee. */
    public static function createRequest(User $user, array $data): DocumentRequest
    {
        $fromCommittee = CommitteeContext::current(request(), $user);
        abort_unless($fromCommittee !== null, 403);

        return DB::transaction(function () use ($user, $data, $fromCommittee): DocumentRequest {
            Gate::forUser($user)->authorize('createRequest', DocumentRequest::class);
            if (! empty($data['requested_document_id'])) {
                $target = self::knownTargets($user, $fromCommittee)->where('committee_key', $data['to_committee_key'])->lockForUpdate()->find($data['requested_document_id']);
                abort_unless($target, 422, 'Choose a currently visible eligible document or use a free-text request.');
            }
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
                'due_at' => empty($data['due_at']) ? null : CarbonImmutable::parse($data['due_at'], 'Asia/Manila')->endOfDay()->utc(),
                'requested_document_id' => $data['requested_document_id'] ?? null,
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
        });
    }

    public static function knownTargets(User $actor, ?string $actingCommittee): Builder
    {
        return Document::visibleTo($actor)->where('status', 'approved')->where('restricted', false)
            ->whereNotIn('committee_key', $actor->committeeKeys())
            ->whereHas('shares', fn ($query) => $query->active()->where('committee_key', $actingCommittee ?? ''));
    }

    /** Offer one of the user's own committee documents to another committee. */
    public static function createOffer(User $user, Document $document, array $data): DocumentRequest
    {
        $documentId = $document->getKey();
        abort_unless($document->getConnection() === DB::connection(), 409);

        return DB::transaction(function () use ($user, $documentId, $data): DocumentRequest {
            $user = $user->fresh();
            abort_unless($user instanceof User, 403);
            $document = Document::query()->lockForUpdate()->findOrFail($documentId);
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

            $notification = new OfferReceived($request->id, self::abbr($request->from_committee_key));
            // Persist the authorized recipient intents in the owning transaction
            // so a deferred callback failure cannot leave a committed offer
            // without durable mail intent. Delivery still waits for commit.
            self::queueCommitteeEmails($request->to_committee_key, $notification);
            CommittedEffect::defer(DB::connection(), fn () => self::notifyCommittee(
                $request->to_committee_key,
                $notification,
                inApp: true,
                email: false,
            ));

            return $request;
        }, 1);
    }

    /**
     * Approve a pending request with documents from the decider's side.
     * Members pick from their OWN committee; admins pick from the request's
     * target (owning) committee. Restricted documents require Admin Send,
     * never request approval, including for administrators.
     *
     * @param  array<int>  $documentIds
     */
    public static function approve(User $decider, DocumentRequest $request, array $documentIds, ?string $note = null): DocumentRequest
    {
        $requestId = $request->getKey();

        return DB::transaction(function () use ($decider, $requestId, $documentIds, $note) {
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->isPending(), 409, 'This request is no longer pending.');
            Gate::forUser($decider)->authorize('decide', $request);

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
                abort_unless(Storage::disk('documents')->exists($doc->stored_path), 422, 'Document unavailable.');
            }

            $request->update([
                'status' => DocumentRequest::STATUS_APPROVED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
                'delivered_at' => now(),
                'delivered_document_ids' => $documents->pluck('id')->all(),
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
            Gate::forUser($decider)->authorize('decide', $request);
            abort_unless($decider->isAdmin() || $decider->belongsToCommittee($request->to_committee_key), 403);

            $doc = Document::query()->lockForUpdate()->findOrFail($request->document_id);
            abort_unless($doc->committee_key === $request->from_committee_key, 409, 'The offered document moved.');
            abort_if($doc->restricted, 403, 'Restricted documents can only be sent by an admin.');
            abort_unless($doc->isApproved(), 422, 'Only approved documents can be shared.');
            abort_unless(Storage::disk('documents')->exists($doc->stored_path), 422, 'Document unavailable.');

            $request->update([
                'status' => DocumentRequest::STATUS_APPROVED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
                'delivered_at' => now(),
                'delivered_document_ids' => [$doc->id],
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
            Gate::forUser($decider)->authorize('decide', $request);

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
            Gate::forUser($user)->authorize('cancel', $request);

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
     * recipients are skipped and reported without refreshing access. Expired or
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
            foreach (collect($recipients)->unique('id') as $recipient) {
                if ($locked->shares()->active()->where('recipient_user_id', $recipient->id)->exists()) {
                    $skipped[] = $recipient->id;

                    continue;
                }
                self::grantUserShare($locked, $recipient, $sharedBy, $attrs);
                $granted[] = $recipient->id;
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
        $share->document_version_id = DocumentVersions::latestApproved($doc)?->id;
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
        $share->document_version_id = DocumentVersions::latestApproved($doc)?->id;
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

    public static function acknowledge(User $actor, DocumentRequest $request): void
    {
        DB::transaction(function () use ($actor, $request): void {
            $actor = $actor->fresh();
            $locked = DocumentRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('acknowledge', $locked);
            abort_if($locked->fulfilled_at !== null, 409, 'Receipt was already confirmed.');
            $ids = $locked->delivered_document_ids ?? [];
            abort_unless($locked->delivered_at !== null && $ids !== [], 422, 'No verified delivery is available.');
            $docs = Document::whereIn('id', $ids)->lockForUpdate()->get();
            abort_unless($docs->count() === count($ids), 422, 'Delivery is no longer accessible.');
            foreach ($docs as $doc) {
                abort_if((int) $doc->uploaded_by === (int) $actor->id, 403, 'The uploader cannot confirm receipt on behalf of another committee.');
                $share = $doc->shares()->active()->where('committee_key', $locked->receivingCommittee())->lockForUpdate()->first();
                $version = $share ? DocumentVersions::approvedVersionForShare($doc, $share) : null;
                abort_unless($share && $version && ! $doc->restricted
                    && $doc->committee_key === ($locked->isOffer() ? $locked->from_committee_key : $locked->to_committee_key)
                    && $actor->can('view', $doc) && Storage::disk('documents')->exists($version->stored_path), 422, 'Delivery is no longer accessible.');
            }
            $locked->update(['fulfilled_at' => now(), 'fulfilled_by' => $actor->id]);
            DocumentActivity::create(['user_id' => $actor->id, 'action' => 'receipt_confirmed', 'meta' => ['request_id' => $locked->id, 'committee_key' => $locked->receivingCommittee()]]);
        });
    }

    public static function deliverPreparedDocument(User $actor, Document $doc): void
    {
        $requests = DocumentRequest::where('fulfillment_document_id', $doc->id)->pending()->lockForUpdate()->get();
        foreach ($requests as $request) {
            if ($doc->restricted || ! $doc->isApproved() || $doc->committee_key !== $request->to_committee_key
                || ! Storage::disk('documents')->exists($doc->stored_path) || ! $doc->uploader?->belongsToCommittee($doc->committee_key)
                || ! $actor->can('decide', $request)) {
                DocumentActivity::create(['document_id' => $doc->id, 'user_id' => $actor->id, 'action' => 'delivery_blocked',
                    'meta' => ['request_id' => $request->id, 'body' => 'Document approved, but request delivery needs an authorized review of file availability, ownership or restrictions.']]);

                continue;
            }
            self::approve($actor, $request, [$doc->id], 'Delivered after full document approval.');
        }
    }

    public static function manageGrant(User $actor, DocumentRequest $request, int $shareId, string $action, ?int $days): void
    {
        DB::transaction(function () use ($actor, $request, $shareId, $action, $days): void {
            $actor = $actor->fresh();
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($request->id);
            $share = $request->shares()->findOrFail($shareId);
            $doc = Document::query()->lockForUpdate()->findOrFail($share->document_id);
            $share = $request->shares()->lockForUpdate()->findOrFail($shareId);
            $share->setRelation('document', $doc);
            Gate::forUser($actor)->authorize('manageGrant', [$request, $share]);
            abort_unless(in_array($action, ['revoke', 'extend'], true), 422);
            if ($action === 'revoke' && ! $share->isActive()) {
                return;
            }
            if ($action === 'extend') {
                abort_unless($days !== null && $days >= 1 && $days <= 30, 422);
                $version = DocumentVersions::approvedVersionForShare($doc, $share);
                abort_unless($version && Storage::disk('documents')->exists($version->stored_path), 422, 'Document unavailable.');
            }
            $previous = $share->expires_at?->toIso8601String();
            $share->update(['expires_at' => $action === 'revoke' ? now() : now()->addDays($days)]);
            DocumentActivity::create(['document_id' => $doc->id, 'user_id' => $actor->id,
                'action' => $action === 'revoke' ? DocumentActivity::UNSHARED : 'share_extended',
                'meta' => ['request_id' => $request->id, 'share_id' => $share->id, 'previous_expiry' => $previous, 'expires_at' => $share->expires_at->toIso8601String()]]);
        });
    }

    public static function comment(User $actor, DocumentRequest $request, string $body): void
    {
        DB::transaction(function () use ($actor, $request, $body): void {
            $actor = $actor->fresh();
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('comment', $request);
            abort_unless(mb_strlen(trim($body)) >= 3 && mb_strlen($body) <= 2000, 422);
            DocumentActivity::create(['user_id' => $actor->id, 'action' => 'request_comment', 'meta' => ['request_id' => $request->id, 'body' => $body]]);
        });
    }

    public static function recover(User $actor, DocumentRequest $request, string $reason): void
    {
        DB::transaction(function () use ($actor, $request, $reason): void {
            $actor = $actor->fresh();
            $request = DocumentRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('recover', $request);
            abort_unless(mb_strlen(trim($reason)) >= 3 && mb_strlen($reason) <= 2000, 422);
            $from = $request->status;
            $request->update(['status' => 'pending', 'decided_by' => null, 'decided_at' => null, 'response_note' => null,
                'fulfillment_document_id' => $request->fulfillmentDocument?->status === 'rejected' ? null : $request->fulfillment_document_id]);
            DocumentActivity::create(['user_id' => $actor->id, 'action' => 'request_recovered', 'meta' => ['request_id' => $request->id, 'from' => $from, 'body' => $reason]]);
        });
    }

    public static function loadHistory(LengthAwarePaginator $requests): void
    {
        $ids = $requests->flatMap(fn ($request) => $request->delivered_document_ids ?? [])->unique()->values()->all();
        $documents = Document::whereIn('id', $ids)
            ->with(['shares' => fn ($query) => $query->active()->with('version')])
            ->get()
            ->keyBy('id');
        $history = DocumentActivity::whereIn('meta->request_id', $requests->pluck('id')->all())
            ->whereIn('action', ['request_comment', 'request_recovered', 'delivery_blocked', 'receipt_confirmed'])
            ->with('user')->oldest('id')->get()->groupBy(fn ($event) => $event->meta['request_id']);
        foreach ($requests as $request) {
            $request->setRelation('requestHistory', $history->get($request->id, collect()));
            $deliveryIds = $request->delivered_document_ids ?? [];
            $available = $deliveryIds !== [] && collect($deliveryIds)->every(function ($id) use ($documents, $request): bool {
                $doc = $documents->get($id);
                if (! $doc || $doc->restricted) {
                    return false;
                }
                $share = $doc->shares->firstWhere('committee_key', $request->receivingCommittee());
                $version = $share ? DocumentVersions::approvedVersionForShare($doc, $share) : null;

                return $share !== null && $version !== null
                    && Storage::disk('documents')->exists($version->stored_path);
            });
            $request->setRelation('deliveryAccessible', $available);
        }
    }

    /** Notify every member account of a committee (admins excluded). */
    public static function notifyCommittee(string $committeeKey, Notification $notification, bool $inApp = true, bool $email = true): void
    {
        self::committeeMembers($committeeKey)->chunkById(100, function ($members) use ($notification, $inApp, $email): void {
            foreach ($members as $member) {
                if ($inApp) {
                    $member->notify(clone $notification);
                }
                if ($email) {
                    self::queueCommitteeEmail($member, $notification);
                }
            }
        });
    }

    /** Persist only the recipient email intents (no in-app delivery). */
    private static function queueCommitteeEmails(string $committeeKey, Notification $notification): void
    {
        self::committeeMembers($committeeKey)->chunkById(100, function ($members) use ($notification): void {
            foreach ($members as $member) {
                self::queueCommitteeEmail($member, $notification);
            }
        });
    }

    private static function committeeMembers(string $committeeKey)
    {
        return User::where('role', User::ROLE_MEMBER)
            ->where(function ($query) use ($committeeKey): void {
                $query->whereHas('activeCommitteeAssignments', fn ($assignments) => $assignments->where('committee_key', $committeeKey))
                    ->orWhere(function ($legacy) use ($committeeKey): void {
                        $legacy->where('committee_key', $committeeKey)
                            ->whereDoesntHave('committeeAssignments');
                    });
            });
    }

    private static function queueCommitteeEmail(User $member, Notification $notification): void
    {
        if ($notification instanceof RequestReceived) {
            MemberEmails::queue($member, "document-request:{$notification->requestId}:received:{$member->id}",
                'Document access request received', ['A document access request is awaiting your committee\'s review.'],
                route('member.requests', ['tab' => 'incoming']), 'Review requests');
        } elseif ($notification instanceof OfferReceived) {
            MemberEmails::queue($member, "document-offer:{$notification->requestId}:received:{$member->id}",
                'Document offer received', ['A document offer is awaiting your committee\'s review.'],
                route('member.requests', ['tab' => 'offers']), 'Review offers');
        }
    }

    /** Notify the row's creator, if their account still exists. */
    protected static function notifyCreator(DocumentRequest $request, Notification $notification): void
    {
        $creator = $request->creator;
        if ($creator) {
            $creator->notify($notification);
            if ($notification instanceof RequestDecided) {
                $isOffer = $request->isOffer();
                $approved = $notification->decision === 'approved';
                $title = $isOffer
                    ? ($approved ? 'Document offer accepted' : 'Document offer declined')
                    : ($approved ? 'Document access request approved' : 'Document access request declined');
                $description = $isOffer
                    ? ($approved ? 'Your document offer was accepted.' : 'Your document offer was declined.')
                    : ($approved ? 'Your document access request was approved.' : 'Your document access request was declined.');
                MemberEmails::queue($creator, "document-request:{$request->id}:decision:{$notification->decision}",
                    $title, [$description], route('member.requests.show', ['docRequest' => $request->id]), 'Open request');
            }
        }
    }

    protected static function abbr(string $key): string
    {
        return config('committees.operational.'.$key.'.abbr', $key);
    }
}
