<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\MemberEmailNotification;
use App\Services\MemberEmails;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Delivers one queued member email on the existing "notifications" database
 * queue. Retries are the queue's own bounded retries (3 attempts, 60s/300s);
 * there is no separate delivery state machine. The intent row makes the job
 * idempotent, so a duplicate job cannot send twice.
 */
final class SendMemberEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly int $emailId,
        public readonly string $subject,
        public readonly array $lines,
        public readonly ?string $actionUrl = null,
        public readonly ?string $actionLabel = null,
    ) {
        $this->onConnection('database')->onQueue('notifications');
        $this->afterCommit();
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        if (config('email-notifications.enabled') !== true) {
            // Pause rather than consume: the intent row stays unsent and the
            // queue retains the job for its bounded retries. Re-enabling the
            // flag lets a still-retrying job deliver; an exhausted job remains
            // visible in failed_jobs for operator review, never silently sent.
            if ($this->job !== null) {
                $this->release(now()->addMinutes(max(1, (int) config('email-notifications.disabled_retry_minutes', 15))));
            }

            return;
        }

        // Outside production, never relay through a live mailer. A misconfigured
        // transport fails visibly instead of marking the intent sent.
        if (! app()->environment('production') && ! in_array(config('mail.default'), ['array', 'log'], true)) {
            throw new \RuntimeException('Member email delivery refused: non-production environments must use the array or log mailer.');
        }

        DB::transaction(function (): void {
            // Serialize duplicate queue jobs. Keep this short transaction
            // bounded by the job timeout and existing SMTP timeout.
            $row = DB::table('notification_emails')->where('id', $this->emailId)->lockForUpdate()->first();
            if ($row === null || $row->sent_at !== null) {
                return;
            }

            $user = User::query()->find($row->user_id);
            if (! $user instanceof User || ! MemberEmails::deliverable($user)) {
                return; // membership or verified address changed after the event
            }

            $user->notify(new MemberEmailNotification($this->subject, $this->lines, $this->actionUrl, $this->actionLabel));

            DB::table('notification_emails')->where('id', $this->emailId)->update([
                'sent_at' => now(),
                'updated_at' => now(),
            ]);
        }, 1);
    }
}
