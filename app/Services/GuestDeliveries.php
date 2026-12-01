<?php

namespace App\Services;

use App\Jobs\SendGuestAcknowledgement;
use App\Jobs\SendGuestDelivery;
use App\Models\Document;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GuestDeliveries
{
    public function authorizeDocument(GuestRequest $request, User $actor, Document $document): void
    {
        Gate::forUser($actor)->authorize('deliver', $request);
        abort_unless($request->deliveryEligible(), 422, 'Verify the requester email before delivery.');
        abort_unless($document->isApproved() && ! $document->restricted
            && $document->committee_key === $request->committee_key
            && (Gate::forUser($actor)->allows('share', $document) || Gate::forUser($actor)->allows('offer', $document)), 403, 'This document is not eligible for guest delivery.');
        abort_unless(Storage::disk('documents')->exists($document->stored_path), 404, 'Document unavailable.');
    }

    public function queue(GuestRequest $request, User $actor, int $documentId, ?int $retryId = null): GuestDeliveryAttempt
    {
        $this->assertLegacyDeliveryEnabled();

        return DB::transaction(function () use ($request, $actor, $documentId, $retryId): GuestDeliveryAttempt {
            $actor = $actor->fresh();
            $locked = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
            $document = Document::query()->lockForUpdate()->findOrFail($documentId);
            $this->authorizeDocument($locked, $actor, $document);
            if ($retryId !== null) {
                $failed = $locked->deliveryAttempts()->lockForUpdate()->findOrFail($retryId);
                if ($failed->status !== 'failed' || $failed->grant->document_id !== $document->id || $failed->grant->revoked_at !== null) {
                    throw ValidationException::withMessages(['delivery' => 'Only a failed, not-yet-retried delivery can be retried.']);
                }
                $failed->grant->update(['revoked_at' => now()]);
            }
            $active = $locked->deliveryGrants()->where('document_id', $document->id)->whereNull('revoked_at')
                ->where('expires_at', '>', now())->whereColumn('download_count', '<', 'download_limit')
                ->whereHas('attempts', fn ($query) => $query->whereIn('status', ['queued', 'sending', 'sent']))->exists();
            if ($active) {
                throw ValidationException::withMessages(['delivery' => 'An active delivery already exists for this document.']);
            }
            $token = bin2hex(random_bytes(32));
            $grant = $locked->deliveryGrants()->create([
                'document_id' => $document->id,
                'document_version_id' => DocumentVersions::latestApproved($document)?->id,
                'created_by' => $actor->id,
                'recipient_email' => $locked->requester_email, 'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(max(1, (int) config('guest_forms.delivery_minutes'))),
                'download_limit' => max(1, (int) config('guest_forms.download_limit')),
            ]);
            $attempt = $locked->deliveryAttempts()->create([
                'guest_delivery_grant_id' => $grant->id, 'queued_at' => now(),
            ]);
            $locked->activities()->create(['actor_id' => $actor->id,
                'action' => $retryId === null ? 'delivery_queued' : 'delivery_retried',
                'from_status' => $locked->status, 'to_status' => $locked->status,
                'meta' => ['attempt_id' => $attempt->id, 'document_id' => $document->id, 'previous_attempt_id' => $retryId],
            ]);
            SendGuestDelivery::dispatch($attempt->id, $token);

            return $attempt;
        });
    }

    /** Stop only new legacy grants; already-issued obligations still complete. */
    private function assertLegacyDeliveryEnabled(): void
    {
        if (! config('guest_forms.legacy_delivery_enabled', true)) {
            throw ValidationException::withMessages([
                'delivery' => 'Guest delivery is retired. Use the authenticated member workflow.',
            ]);
        }
    }

    /** A receipt token is never a download token, and never returned to portal users. */
    public function prepareAcknowledgement(GuestRequest $request, ?GuestDeliveryGrant $grant = null): string
    {
        $token = bin2hex(random_bytes(32));
        $request->update(['ack_token_hash' => hash('sha256', $token),
            'ack_recipient_hash' => hash('sha256', strtolower(trim($request->requester_email))),
            'ack_expires_at' => $grant?->expires_at ?? now()->addDay(), 'ack_sent_at' => null, 'ack_grant_id' => $grant?->id]);

        return $token;
    }

    public function inviteTrackingReceipt(GuestRequest $request, User $actor): void
    {
        $this->assertLegacyDeliveryEnabled();

        DB::transaction(function () use ($request, $actor): void {
            $actor = $actor->fresh();
            $request = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('inviteReceipt', $request);
            abort_unless($request->deliveryEligible(), 422, 'Verify the requester email first.');
            if ($request->ack_token_hash && $request->ack_expires_at?->isFuture()) {
                throw ValidationException::withMessages(['delivery' => 'An active receipt invitation already exists.']);
            }
            $token = $this->prepareAcknowledgement($request);
            $request->activities()->create(['actor_id' => $actor->id, 'action' => 'receipt_invitation_queued']);
            SendGuestAcknowledgement::dispatch($request->id, $token);
        });
    }

    public function validateAcknowledgement(GuestRequest $request, string $token): void
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $token) === 1 && $request->ack_token_hash
            && hash_equals($request->ack_token_hash, hash('sha256', $token)) && $request->ack_expires_at?->isFuture()
            && $request->ack_sent_at && $request->delivered_at && ! $request->fulfilled_at
            && $request->ack_recipient_hash && hash_equals($request->ack_recipient_hash, hash('sha256', strtolower(trim($request->requester_email))))
            && $request->deliveryEligible(), 403, 'This receipt link is invalid or expired.');
        if ($request->committee_key === 'cads') {
            abort_unless($request->tracking_number && $request->status === GuestRequest::APPROVED && $request->ack_grant_id === null, 403);

            return;
        }
        $grant = $request->deliveryGrants()->with(['document', 'version'])->lockForUpdate()->find($request->ack_grant_id);
        $version = $grant?->document ? DocumentVersions::approvedVersionForGrant($grant->document, $grant->version) : null;
        abort_unless($request->status === GuestRequest::APPROVED && $grant && ! $grant->revoked_at && $grant->expires_at->isFuture()
            && hash_equals($grant->recipient_email, $request->requester_email) && $grant->attempts()->where('status', 'sent')->exists()
            && $grant->document && $version && ! $grant->document->restricted
            && $grant->document->committee_key === $request->committee_key && Storage::disk('documents')->exists($version->stored_path), 403, 'This receipt link is invalid or expired.');
    }

    public function acknowledge(int $requestId, string $token): void
    {
        DB::transaction(function () use ($requestId, $token): void {
            $request = GuestRequest::query()->lockForUpdate()->findOrFail($requestId);
            $this->validateAcknowledgement($request, $token);
            $request->update(['fulfilled_at' => now(), 'ack_token_hash' => null]);
            $request->activities()->create(['action' => 'guest_acknowledged', 'meta' => ['mode' => $request->committee_key === 'cads' ? 'tracking' : 'document']]);
        });
    }

    public function revoke(GuestRequest $request, User $actor, string $grantId, string $reason): void
    {
        DB::transaction(function () use ($request, $actor, $grantId, $reason): void {
            $actor = $actor->fresh();
            $request = GuestRequest::query()->lockForUpdate()->findOrFail($request->id);
            Gate::forUser($actor)->authorize('revoke', $request);
            $grant = $request->deliveryGrants()->lockForUpdate()->findOrFail($grantId);
            if ($grant->revoked_at) {
                return;
            }
            $grant->update(['revoked_at' => now()]);
            if ($request->ack_grant_id === $grant->id) {
                $request->update(['ack_token_hash' => null]);
            }
            $request->activities()->create(['actor_id' => $actor->id, 'action' => 'delivery_revoked', 'notes' => $reason, 'meta' => ['grant_id' => $grant->id]]);
        });
    }
}
