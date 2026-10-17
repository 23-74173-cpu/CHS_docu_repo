<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class RequestShareStatus extends Notification
{
    public function __construct(public readonly int $requestId, public readonly bool $lapsed, public readonly bool $owner = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->lapsed ? 'Document request access lapsed' : 'Granted request access expires soon',
            'body' => 'Review access for document request #'.$this->requestId.'.',
            'url' => route('member.requests', ['tab' => $this->owner ? 'incoming' : 'outgoing']), 'request_id' => $this->requestId];
    }
}
