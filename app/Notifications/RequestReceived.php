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
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => "New document request from {$this->fromAbbr}",
            'body' => "“{$this->subject}” — open Requests to review.",
            'url' => route('member.requests', ['tab' => 'incoming']),
            'request_id' => $this->requestId,
        ];
    }
}
