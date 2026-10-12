<?php

namespace App\Services;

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

            $documents = Document::whereIn('id', $documentIds)->get();
            abort_if($documents->isEmpty(), 422, 'Choose at least one document.');

            foreach ($documents as $doc) {
                abort_unless($doc->committee_key === $owningKey, 403);
                // Restricted documents move only through Admin Send, never
                // through request approval — not even as an admin override.
                abort_if($doc->restricted, 403, 'Restricted documents can only be sent by an admin.');
            }

            $request->update([
                'status' => DocumentRequest::STATUS_APPROVED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            foreach ($documents as $doc) {
                self::grantShare($doc, $request->from_committee_key, $decider->id, [
                    'source' => DocumentShare::SOURCE_REQUEST,
                    'request_id' => $request->id,
                    'expires_at' => now()->addDays((int) config('documents.share_expiry_days', 7)),
                ]);
                DocumentActivity::create([
                    'document_id' => $doc->id,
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
                $request->id, $request->subject, 'approved', $note, $documents->count(), $request->requestedItemLabel()
            ));

            return $request->fresh();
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

            $doc = Document::findOrFail($request->document_id);
            abort_unless($doc->committee_key === $request->from_committee_key, 409, 'The offered document moved.');
            abort_if($doc->restricted, 403, 'Restricted documents can only be sent by an admin.');

            $request->update([
                'status' => DocumentRequest::STATUS_APPROVED,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'response_note' => $note,
            ]);

            self::grantShare($doc, $request->to_committee_key, $decider->id, [
                'source' => DocumentShare::SOURCE_OFFER,
                'request_id' => $request->id,
                'expires_at' => now()->addDays((int) config('documents.share_expiry_days', 7)),
            ]);

            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $decider->id,
                'action' => DocumentActivity::SHARED,
                'meta' => ['to' => $request->to_committee_key, 'request_id' => $request->id],
            ]);
            DocumentActivity::create([
                'document_id' => $doc->id,
                'user_id' => $decider->id,
                'action' => DocumentActivity::APPROVED,
                'meta' => ['request_id' => $request->id],
            ]);

            self::notifyCreator($request, new RequestDecided(
                $request->id, $request->subject, 'approved', $note, 1, $request->requestedItemLabel()
            ));

            return $request->fresh();
        });
    }

    /** Decline: neutral outcome, no share, optional note. Nothing is revealed. */
    public static function decline(User $decider, DocumentRequest $request, ?string $note = null): DocumentRequest
    {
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

    /**
     * Create the share, or refresh an existing (even expired) row.
     * The unique (document, committee) pair must never 500 on re-grant.
     */
    public static function grantShare(Document $doc, string $committeeKey, ?int $sharedBy, array $attrs): DocumentShare
    {
        $share = DocumentShare::firstOrNew([
            'document_id' => $doc->id,
            'committee_key' => $committeeKey,
        ]);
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

        $share = DocumentShare::firstOrNew([
            'document_id' => $doc->id,
            'recipient_user_id' => $recipient->id,
        ]);
        $share->committee_key = null;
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
