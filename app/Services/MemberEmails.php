<?php

namespace App\Services;

use App\Jobs\SendMemberEmail;
use App\Models\User;
use App\Support\CommittedEffect;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Queues one operational email to one registered member.
 *
 * Call it from inside the transaction that persists the business change: the
 * intent row is written atomically, and the job is pushed only after commit.
 * The event string must identify the resource (for example
 * "committee_request.decided:42") so the unique key blocks a duplicate send
 * for the same event and recipient.
 *
 * The existing Google sign-in verifies the exact address against Google's
 * verified-email claim. Changing the address clears email_verified_at; another
 * verified Google sign-in is required before mail resumes.
 */
final class MemberEmails
{
    public static function deliverable(User $user): bool
    {
        return $user->exists && $user->isMember()
            && is_string($user->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL) !== false
            && ($user->getAttributes()['email_verified_at'] ?? null) !== null;
    }

    /**
     * @param  list<string>  $lines
     */
    public static function queue(
        User $recipient,
        string $event,
        string $subject,
        array $lines,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
    ): void {
        if (config('email-notifications.enabled') !== true || $event === '' || $subject === '' || ! self::deliverable($recipient)) {
            return;
        }

        // Links must point at this application; a handler cannot inject an
        // arbitrary destination into a member's inbox.
        $base = rtrim((string) config('app.url'), '/').'/';
        if ($actionUrl === null || $actionLabel === null || ! str_starts_with($actionUrl, $base)) {
            $actionUrl = null;
            $actionLabel = null;
        }

        DB::transaction(function () use ($recipient, $event, $subject, $lines, $actionUrl, $actionLabel): void {
            try {
                $id = DB::table('notification_emails')->insertGetId([
                    'dedupe_key' => hash('sha256', $event.'|'.$recipient->getKey()),
                    'user_id' => $recipient->getKey(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (QueryException $exception) {
                // Exact duplicate: this event was already queued for this member.
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    return;
                }

                throw $exception;
            }

            // Queue insertion happens after this intent transaction commits.
            // The queue's own failure handling applies; no second recovery table.
            CommittedEffect::defer(DB::connection(), fn () => SendMemberEmail::dispatch(
                $id,
                $subject,
                array_values($lines),
                $actionUrl,
                $actionLabel,
            ));
        }, 1);
    }
}
