<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * The requester's own row was approved or declined. Neutral wording,
 * no document titles — a declined row must reveal nothing.
 */
class RequestDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public function backoff(): array
    {
        return [5, 30, 120];
    }

    public function __construct(
        public readonly int $requestId,
        public readonly string $subject,
        public readonly string $decision,
        public readonly ?string $note = null,
        public readonly int $sharedCount = 0,
        public readonly string $requestedItem = 'General document access',
    ) {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $body = $this->decision === 'approved'
            ? "“{$this->subject}” ({$this->requestedItem}) was approved — {$this->sharedCount} document(s) shared."
            : "“{$this->subject}” ({$this->requestedItem}) was declined.";
        if ($this->note) {
            $body .= " Note: {$this->note}";
        }

        return [
            'title' => $this->decision === 'approved' ? 'Request approved' : 'Request declined',
            'body' => $body,
            'requested_item' => $this->requestedItem,
            'url' => route('member.requests', ['tab' => 'outgoing']),
            'request_id' => $this->requestId,
        ];
    }
}
