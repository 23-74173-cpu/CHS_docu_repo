<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class GuestRequestUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $requestId, public readonly string $reference)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => 'Guest request awaiting review', 'body' => $this->reference,
            'url' => route('guest-requests.index', ['q' => $this->reference]), 'guest_request_id' => $this->requestId];
    }
}
