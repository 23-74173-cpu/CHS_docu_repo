<?php

namespace Tests\Unit;

use App\Jobs\SendMemberEmail;
use App\Models\User;
use App\Notifications\MemberEmailNotification;
use App\Services\MemberEmails;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

/**
 * Pure contracts only: no application bootstrap, database, queue worker,
 * mail transport or network. These run under --no-configuration.
 */
final class MemberEmailTest extends TestCase
{
    private function member(array $attributes = []): User
    {
        $user = new User;
        $user->setRawAttributes(array_merge([
            'id' => 7,
            'role' => User::ROLE_MEMBER,
            'email' => 'member@example.invalid',
            'email_verified_at' => '2026-11-29 12:00:00',
        ], $attributes));
        $user->exists = true;

        return $user;
    }

    public function test_only_registered_members_with_a_current_valid_address_are_deliverable(): void
    {
        $this->assertTrue(MemberEmails::deliverable($this->member()));
        $this->assertFalse(MemberEmails::deliverable($this->member(['role' => User::ROLE_ADMIN])));
        $this->assertFalse(MemberEmails::deliverable($this->member(['email' => 'not-an-address'])));
        $this->assertFalse(MemberEmails::deliverable($this->member(['email' => ''])));
        $this->assertFalse(MemberEmails::deliverable($this->member(['email' => null])));
        $this->assertFalse(MemberEmails::deliverable($this->member(['email_verified_at' => null])));

        $unsaved = $this->member();
        $unsaved->exists = false;
        $this->assertFalse(MemberEmails::deliverable($unsaved));
    }

    public function test_notification_is_mail_only_and_reusable(): void
    {
        $notification = new MemberEmailNotification('Request decided', ['Line one.', 'Line two.'], 'https://uim.example.invalid/member/requests/7', 'Open request');

        $this->assertSame(['mail'], $notification->via($this->member()));

        $message = $notification->toMail($this->member());
        $this->assertInstanceOf(MailMessage::class, $message);
        $this->assertSame('Request decided', $message->subject);
        $this->assertSame(['Line one.', 'Line two.'], $message->introLines);
        $this->assertSame('Open request', $message->actionText);
        $this->assertSame('https://uim.example.invalid/member/requests/7', $message->actionUrl);
    }

    public function test_notification_without_an_action_still_renders(): void
    {
        $message = (new MemberEmailNotification('Notice', ['Only text.']))->toMail($this->member());

        $this->assertNull($message->actionText);
        $this->assertNull($message->actionUrl);
        $this->assertSame(['Only text.'], $message->introLines);
    }

    public function test_job_uses_the_existing_queue_with_bounded_retries_and_after_commit(): void
    {
        $job = new SendMemberEmail(1, 'Subject', ['Line'], null, null);

        $this->assertSame(3, $job->tries);
        $this->assertSame([60, 300], $job->backoff());
        $this->assertSame('notifications', $job->queue);
        $this->assertSame('database', $job->connection);
        $this->assertTrue($job->afterCommit);
    }

    public function test_queue_is_fail_closed_when_the_global_flag_is_off(): void
    {
        $previous = Container::getInstance();

        try {
            $app = new Application('/tmp/opencode'); // Container only; never bootstrapped.
            $app->instance('config', new Repository([
                'email-notifications' => ['enabled' => false],
            ]));
            Container::setInstance($app);
            Facade::clearResolvedInstances();

            // No database or queue binding exists: any attempt to write an
            // intent row or dispatch a job would fail loudly here.
            MemberEmails::queue($this->member(), 'committee_request.decided:42', 'Subject', ['Line']);
            $this->addToAssertionCount(1);
        } finally {
            Container::setInstance($previous);
            Facade::clearResolvedInstances();
        }
    }
}
