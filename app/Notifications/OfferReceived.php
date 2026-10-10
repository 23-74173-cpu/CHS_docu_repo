<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A committee offered a document to the recipient's committee.
 * Deliberately names NO document: the recipient has no access yet,
 * and the subject may default to the document title.
 */
class OfferReceived extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $requestId,
        public readonly string $fromAbbr,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => "New document offer from {$this->fromAbbr}",
            'body' => 'Open the Offers tab to review it.',
            'url' => route('member.requests', ['tab' => 'offers']),
            'request_id' => $this->requestId,
        ];
    }
}
