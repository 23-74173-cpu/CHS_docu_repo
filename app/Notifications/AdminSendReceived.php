<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** An administrator shared documents with the recipient's committee. */
class AdminSendReceived extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $sharedCount,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New documents from your administrator',
            'body' => "{$this->sharedCount} document(s) shared with your committee.",
            'url' => route('member.documents', ['tab' => 'shared']),
        ];
    }
}
