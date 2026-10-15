<?php

namespace App\Services;

use App\Jobs\SendGuestDelivery;
use App\Models\Document;
use App\Models\GuestDeliveryAttempt;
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
        return DB::transaction(function () use ($request, $actor, $documentId, $retryId): GuestDeliveryAttempt {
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
                'document_id' => $document->id, 'created_by' => $actor->id,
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
}
