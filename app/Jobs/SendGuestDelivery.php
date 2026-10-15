<?php

namespace App\Jobs;

use App\Mail\GuestDeliveryMail;
use App\Models\GuestDeliveryAttempt;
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
            $url = URL::temporarySignedRoute('guest-delivery.download', $grant->expires_at, ['grant' => $grant->id, 'token' => $this->token]);
            Mail::to($grant->recipient_email)->send(new GuestDeliveryMail($grant->request->reference, $url, $grant->download_limit));
            $attempt->update(['status' => 'sent', 'sent_at' => now()]);
            $grant->request->activities()->create(['action' => 'delivery_sent', 'meta' => ['attempt_id' => $attempt->id]]);
        } catch (Throwable $exception) {
            $this->failed($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $attempt = GuestDeliveryAttempt::find($this->attemptId);
        if ($attempt && $attempt->status !== 'sent') {
            // Provider exceptions may contain credentials or signed URLs.
            $attempt->update(['status' => 'failed', 'failed_at' => now(),
                'error_message' => 'Delivery failed. Check recipient eligibility, document access, private storage, and mail configuration.']);
            $attempt->request->activities()->create(['action' => 'delivery_failed', 'meta' => ['attempt_id' => $attempt->id]]);
        }
    }
}
