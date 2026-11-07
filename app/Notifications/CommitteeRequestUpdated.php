<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CommitteeRequestUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $requestId,
        public readonly string $subject,
        public readonly string $event,
        public readonly ?string $detail = null,
    ) {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [5, 30, 120];
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $messages = [
            'assigned' => ['Request assigned', 'A responsible officer was assigned to this request.'],
            'review_assigned' => ['Committee Member review assigned', 'A Project Head submitted the request and assigned you to review it.'],
            'deadline' => ['Request deadline updated', 'The due date for this request changed.'],
            'clarification' => ['Clarification requested', 'Additional information was requested for this request.'],
            'comment' => ['New request comment', 'A new comment was added to this request.'],
            'decision' => ['Request decision recorded', 'The request received a formal decision.'],
            'completed' => ['Request completed', 'Approved work was marked completed.'],
        ];
        [$title, $body] = $messages[$this->event] ?? ['Request updated', 'A committee request was updated.'];

        if ($this->detail !== null && $this->detail !== '') {
            $body .= ' '.$this->detail;
        }

        $route = $notifiable instanceof User && $notifiable->isAdmin()
            ? 'admin.committee-requests'
            : 'member.committee-requests';

        return [
            'title' => $title,
            'body' => $body,
            'url' => route($route),
            'committee_request_id' => $this->requestId,
        ];
    }
}
