<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class GuestDeliveryFailed extends Notification
{
    public function __construct(public readonly int $requestId) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => 'Guest delivery needs attention', 'body' => 'Review the failed delivery and verify eligibility before retrying.',
            'url' => route('guest-requests.index'), 'guest_request_id' => $this->requestId];
    }
}
