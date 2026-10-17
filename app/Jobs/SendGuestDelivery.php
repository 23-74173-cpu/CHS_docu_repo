<?php

namespace App\Jobs;

use App\Mail\GuestDeliveryMail;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestRequest;
use App\Notifications\GuestDeliveryFailed;
use App\Services\GuestDeliveries;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class SendGuestDelivery implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly int $attemptId, public readonly string $token)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(GuestDeliveries $deliveries): void
    {
        $claimed = DB::transaction(function (): bool {
            $attempt = GuestDeliveryAttempt::query()->lockForUpdate()->findOrFail($this->attemptId);
            if ($attempt->status !== 'queued') {
                return false;
            }
            $attempt->update(['status' => 'sending', 'started_at' => now()]);

            return true;
        });
        if (! $claimed) {
            return;
        }
        try {
            $attempt = GuestDeliveryAttempt::with(['grant.request', 'grant.creator', 'grant.document'])->findOrFail($this->attemptId);
            $grant = $attempt->grant;
            abort_unless($grant->creator && $grant->document && $grant->revoked_at === null && $grant->expires_at->isFuture()
                && hash_equals($grant->token_hash, hash('sha256', $this->token))
                && hash_equals($grant->recipient_email, $grant->request->requester_email), 403);
            $deliveries->authorizeDocument($grant->request, $grant->creator, $grant->document);
            $ackToken = DB::transaction(function () use ($deliveries, $grant): string {
                $request = GuestRequest::query()->lockForUpdate()->findOrFail($grant->guest_request_id);

                return $deliveries->prepareAcknowledgement($request, $grant);
            });
            $ackUrl = URL::temporarySignedRoute('guest-receipt.show', $grant->expires_at, ['guestRequest' => $grant->guest_request_id, 'token' => $ackToken]);
            $url = URL::temporarySignedRoute('guest-delivery.download', $grant->expires_at, ['grant' => $grant->id, 'token' => $this->token]);
            Mail::to($grant->recipient_email)->send(new GuestDeliveryMail($grant->request->reference, $url, $grant->download_limit, $ackUrl));
            DB::transaction(function () use ($attempt, $grant, $ackToken, $deliveries): void {
                $request = GuestRequest::query()->lockForUpdate()->findOrFail($grant->guest_request_id);
                $current = $request->deliveryGrants()->lockForUpdate()->findOrFail($grant->id);
                abort_unless(! $current->revoked_at && $current->expires_at->isFuture()
                    && hash_equals((string) $request->ack_token_hash, hash('sha256', $ackToken)), 403);
                $deliveries->authorizeDocument($request, $current->creator, $current->document);
                $attempt->update(['status' => 'sent', 'sent_at' => now()]);
                $request->update(['delivered_at' => now(), 'ack_sent_at' => now()]);
                $request->activities()->create(['action' => 'delivery_sent', 'meta' => ['attempt_id' => $attempt->id]]);
            });
        } catch (Throwable $exception) {
            $this->failed($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        DB::transaction(function (): void {
            $seed = GuestDeliveryAttempt::find($this->attemptId);
            if (! $seed) {
                return;
            }
            GuestRequest::query()->lockForUpdate()->findOrFail($seed->guest_request_id);
            $attempt = GuestDeliveryAttempt::query()->lockForUpdate()->find($this->attemptId);
            if ($attempt && ! in_array($attempt->status, ['sent', 'failed'], true)) {
                // Provider exceptions may contain credentials or signed URLs.
                $attempt->update(['status' => 'failed', 'failed_at' => now(),
                    'error_message' => 'Delivery failed. Check recipient eligibility, document access, private storage, and mail configuration.']);
                $attempt->request->activities()->create(['action' => 'delivery_failed', 'meta' => ['attempt_id' => $attempt->id]]);
                $attempt->grant->creator?->notify(new GuestDeliveryFailed($attempt->guest_request_id));
            }
        });
    }
}
