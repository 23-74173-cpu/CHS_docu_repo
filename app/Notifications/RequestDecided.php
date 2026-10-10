<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * The requester's own row was approved or declined. Neutral wording,
 * no document titles — a declined row must reveal nothing.
 */
class RequestDecided extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $requestId,
        public readonly string $subject,
        public readonly string $decision,
        public readonly ?string $note = null,
        public readonly int $sharedCount = 0,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $body = $this->decision === 'approved'
            ? "“{$this->subject}” was approved — {$this->sharedCount} document(s) shared."
            : "“{$this->subject}” was declined.";
        if ($this->note) {
            $body .= " Note: {$this->note}";
        }

        return [
            'title' => $this->decision === 'approved' ? 'Request approved' : 'Request declined',
            'body' => $body,
            'url' => route('member.requests', ['tab' => 'outgoing']),
            'request_id' => $this->requestId,
        ];
    }
}
