<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Mail-only notification for one operational message. It is sent
 * synchronously inside SendMemberEmail, so it is not queued again and never
 * touches the in-app database inbox (which stays database-only).
 */
final class MemberEmailNotification extends Notification
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        private readonly string $subject,
        private readonly array $lines,
        private readonly ?string $actionUrl = null,
        private readonly ?string $actionLabel = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->subject)
            ->greeting('CHS SC · UIM');

        foreach ($this->lines as $line) {
            $message->line($line);
        }

        if ($this->actionUrl !== null && $this->actionLabel !== null) {
            $message->action($this->actionLabel, $this->actionUrl);
        }

        return $message->salutation('This is an automated message from the UIM portal. Please do not reply.');
    }
}
