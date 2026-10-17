<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * A committee filed an access request addressed to the recipient's
 * committee. The subject is the requester's own words (no document info).
 */
class RequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function backoff(): array
    {
        return [5, 30, 120];
    }

    public function __construct(
        public readonly int $requestId,
        public readonly string $fromAbbr,
        public readonly string $subject,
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
        return [
            'title' => "New document request from {$this->fromAbbr}",
            'body' => "“{$this->subject}” ({$this->requestedItem}) — open Requests to review.",
            'requested_item' => $this->requestedItem,
            'url' => route('member.requests', ['tab' => 'incoming']),
            'request_id' => $this->requestId,
        ];
    }
}
