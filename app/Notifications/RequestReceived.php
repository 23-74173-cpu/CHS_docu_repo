<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A committee filed an access request addressed to the recipient's
 * committee. The subject is the requester's own words (no document info).
 */
class RequestReceived extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $requestId,
        public readonly string $fromAbbr,
        public readonly string $subject,
    ) {}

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
