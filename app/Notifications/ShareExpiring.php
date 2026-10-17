<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * A share held by the recipient or their committee expires tomorrow. The title
 * is safe here: the share is still active, so access already exists.
 */
class ShareExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function backoff(): array
    {
        return [5, 30, 120];
    }

    public function __construct(
        public readonly string $documentTitle,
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
            'title' => 'Shared access expiring tomorrow',
            'body' => "“{$this->documentTitle}” — download what you need.",
            'url' => $notifiable instanceof User && $notifiable->isExecutiveAdmin()
                ? route('admin.dashboard')
                : route('member.documents', ['tab' => 'shared']),
        ];
    }
}
