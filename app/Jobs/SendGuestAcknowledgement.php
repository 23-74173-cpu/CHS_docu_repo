<?php

namespace App\Jobs;

use App\Mail\GuestAcknowledgementMail;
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

class SendGuestAcknowledgement implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly int $requestId, public readonly string $token)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(GuestDeliveries $deliveries): void
    {
        try {
            DB::transaction(function (): void {
                $request = GuestRequest::query()->lockForUpdate()->findOrFail($this->requestId);
                if ($request->ack_sent_at || ! $request->ack_token_hash || ! hash_equals($request->ack_token_hash, hash('sha256', $this->token))) {
                    return;
                }
                abort_unless($request->committee_key === 'cads' && $request->tracking_number && $request->status === GuestRequest::APPROVED
                    && ! $request->fulfilled_at && $request->ack_expires_at?->isFuture() && $request->deliveryEligible()
                    && hash_equals((string) $request->ack_recipient_hash, hash('sha256', strtolower(trim($request->requester_email)))), 403);
                $url = URL::temporarySignedRoute('guest-receipt.show', $request->ack_expires_at, ['guestRequest' => $request->id, 'token' => $this->token]);
                Mail::to($request->requester_email)->send(new GuestAcknowledgementMail($request->reference, $url));
                $request->update(['ack_sent_at' => now(), 'delivered_at' => now()]);
                $request->activities()->create(['action' => 'tracking_receipt_sent']);
            });
        } catch (Throwable $exception) {
            $this->failed($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        DB::transaction(function (): void {
            $request = GuestRequest::query()->lockForUpdate()->find($this->requestId);
            if (! $request || $request->ack_sent_at || ! hash_equals((string) $request->ack_token_hash, hash('sha256', $this->token))) {
                return;
            }
            $request->update(['ack_token_hash' => null]);
            $request->activities()->create(['action' => 'receipt_invitation_failed', 'notes' => 'Receipt invitation failed. Verify eligibility and mail configuration before retrying.']);
            $request->trackingAssignee?->notify(new GuestDeliveryFailed($request->id));
        });
    }
}
