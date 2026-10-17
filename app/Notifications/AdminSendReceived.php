<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** An administrator shared documents with the recipient's committee. */
class AdminSendReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function backoff(): array
    {
        return [5, 30, 120];
    }

    public function __construct(
        public readonly int $sharedCount,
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
            'title' => 'New documents from your administrator',
            'body' => $notifiable instanceof User && $notifiable->isExecutiveAdmin()
                ? "{$this->sharedCount} document(s) were shared directly with you."
                : "{$this->sharedCount} document(s) shared with your committee.",
            'url' => $notifiable instanceof User && $notifiable->isExecutiveAdmin()
                ? route('admin.dashboard')
                : route('member.documents', ['tab' => 'shared']),
        ];
    }
}
