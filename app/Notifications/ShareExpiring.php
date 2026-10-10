<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A share the recipient's committee holds expires tomorrow. The title
 * is safe here: the share is still active, so access already exists.
 */
class ShareExpiring extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $documentTitle,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Shared access expiring tomorrow',
            'body' => "“{$this->documentTitle}” — download what you need.",
            'url' => route('member.documents', ['tab' => 'shared']),
        ];
    }
}
