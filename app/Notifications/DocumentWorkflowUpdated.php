<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DocumentWorkflowUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $documentId,
        public readonly string $title,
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

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $messages = [
            'submitted' => ['Document submitted for review', 'A document was submitted for Project Head review.'],
            'committee_member_review_assigned' => ['Document assigned for Committee Member review', 'A Project Head submitted the document and assigned you as its reviewer.'],
            'resubmitted' => ['Document resubmitted', 'A revised document was resubmitted for review.'],
            'review_forwarded' => ['Document forwarded for approval', 'A reviewed document is awaiting Facilitating Officer approval.'],
            'review_returned' => ['Document returned for revision', 'A document was returned with revision feedback.'],
            'approval_returned' => ['Document returned to review', 'A document was sent back to the Project Head review stage.'],
            'approval_returned_to_committee_member' => ['Document returned to review', 'A document was sent back to its assigned Committee Member reviewer.'],
            'approved' => ['Document approved', 'A document was approved and is now shareable.'],
            'rejected' => ['Document rejected', 'A document was rejected with a reason.'],
            'override' => ['Document decision overridden', 'An Adviser recorded an override decision.'],
            'routed_to_adviser' => ['Document needs an Adviser', 'The uploader holds the only stage authority, so an Adviser must act.'],
            'copied' => ['Draft created from rejected document', 'A new draft was created from a rejected document.'],
            'revision_uploaded' => ['Document revision uploaded', 'A new version was uploaded as a draft and needs review.'],
        ];
        [$title, $body] = $messages[$this->event] ?? ['Document updated', 'A document workflow event occurred.'];

        if ($this->detail !== null && $this->detail !== '') {
            $body .= ' '.$this->detail;
        }

        $route = $notifiable instanceof User && $notifiable->isAdmin()
            ? 'admin.documents'
            : 'member.documents';

        return [
            'title' => $title,
            'body' => $body,
            'url' => route($route),
            'document_id' => $this->documentId,
            'document_title' => $this->title,
        ];
    }
}
