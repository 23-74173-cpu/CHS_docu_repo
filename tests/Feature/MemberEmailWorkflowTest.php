<?php

namespace Tests\Feature;

use App\Jobs\SendMemberEmail;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\MemberEmailNotification;
use App\Notifications\OfferReceived;
use App\Notifications\RequestReceived;
use App\Services\CommitteeContext;
use App\Services\DocumentRequests;
use App\Services\MemberEmails;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class MemberEmailWorkflowTest extends TestCase
{
    // Each test must not inherit committee recipients created by another case.
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'email-notifications.enabled' => false,
            'mail.default' => 'array',
        ]);
    }

    private function runNotificationWorker(int $tries = 3): void
    {
        $exitCode = Artisan::call('queue:work', [
            'connection' => 'database',
            '--queue' => 'notifications',
            '--once' => true,
            '--stop-when-empty' => true,
            '--tries' => $tries,
            '--timeout' => 60,
            '--no-interaction' => true,
        ]);

        $this->assertSame(0, $exitCode, Artisan::output());
    }

    private function arrayTransport(): ArrayTransport
    {
        $transport = app('mail.manager')->mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);

        return $transport;
    }

    public function test_database_queue_worker_delivers_once_through_the_array_transport(): void
    {
        config([
            'email-notifications.enabled' => true,
            'mail.default' => 'array',
            'queue.default' => 'database',
        ]);
        $recipient = $this->member('chear');
        $event = 'worker:synthetic:1';

        MemberEmails::queue($recipient, $event, 'Synthetic worker notice', ['Synthetic body.']);
        $intent = DB::table('notification_emails')->where('user_id', $recipient->id)->firstOrFail();
        $this->assertSame(1, DB::table('jobs')->where('queue', 'notifications')->count());

        $this->runNotificationWorker();

        $transport = $this->arrayTransport();
        $this->assertCount(1, $transport->messages());
        $message = $transport->messages()->first()->getOriginalMessage();
        $this->assertSame($recipient->email, $message->getTo()[0]->getAddress());
        $this->assertNotNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
        $this->assertSame(0, DB::table('jobs')->where('queue', 'notifications')->count());

        MemberEmails::queue($recipient, $event, 'Synthetic worker notice', ['Synthetic body.']);
        SendMemberEmail::dispatch((int) $intent->id, 'Synthetic worker notice', ['Synthetic body.']);
        $this->runNotificationWorker();
        $this->assertCount(1, $transport->messages(), 'A duplicate event/job must not deliver twice.');
    }

    public function test_disabled_worker_releases_pending_intent_and_reenabled_worker_delivers(): void
    {
        config([
            'email-notifications.enabled' => true,
            'email-notifications.disabled_retry_minutes' => 15,
            'mail.default' => 'array',
            'queue.default' => 'database',
        ]);
        $recipient = $this->member('chear');
        MemberEmails::queue($recipient, 'worker:disabled:1', 'Pending notice', ['Pending body.']);
        $intent = DB::table('notification_emails')->where('user_id', $recipient->id)->firstOrFail();

        config(['email-notifications.enabled' => false]);
        $this->runNotificationWorker();

        $this->assertCount(0, $this->arrayTransport()->messages());
        $this->assertNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
        $pending = DB::table('jobs')->where('queue', 'notifications')->first();
        $this->assertNotNull($pending, 'Disabled delivery must remain queued for review/resumption.');
        $this->assertGreaterThan(now()->timestamp, (int) $pending->available_at);

        $this->travel(16)->minutes();
        config(['email-notifications.enabled' => true]);
        $this->runNotificationWorker();

        $this->assertCount(1, $this->arrayTransport()->messages());
        $this->assertNotNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
    }

    public function test_changed_or_unverified_recipient_is_not_sent_and_intent_remains_unsent(): void
    {
        config([
            'email-notifications.enabled' => true,
            'mail.default' => 'array',
            'queue.default' => 'database',
        ]);
        $recipient = $this->member('chear');
        MemberEmails::queue($recipient, 'worker:changed-address:1', 'Old address notice', ['Private body.']);
        $intent = DB::table('notification_emails')->where('user_id', $recipient->id)->firstOrFail();
        $recipient->forceFill(['email' => 'changed@example.test', 'email_verified_at' => null])->save();

        $this->runNotificationWorker();

        $this->assertCount(0, $this->arrayTransport()->messages());
        $this->assertNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
        $this->assertSame(0, DB::table('jobs')->where('queue', 'notifications')->count());
    }

    public function test_transport_failure_fails_the_job_but_preserves_the_unsent_intent(): void
    {
        config([
            'email-notifications.enabled' => true,
            'mail.default' => 'array',
            'queue.default' => 'database',
        ]);
        $transport = new class implements TransportInterface
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new RuntimeException('Synthetic array transport failure.');
            }

            public function __toString(): string
            {
                return 'synthetic-array-failure';
            }
        };
        Mail::extend('array', fn ($app): Mailer => new Mailer('array', $app['view'], $transport, $app['events']));
        Mail::purge('array');

        $recipient = $this->member('chear');
        MemberEmails::queue($recipient, 'worker:transport-failure:1', 'Pending after failure', ['Synthetic body.']);
        $intent = DB::table('notification_emails')->where('user_id', $recipient->id)->firstOrFail();

        $this->runNotificationWorker();

        $this->assertNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
        $firstAttempt = DB::table('jobs')->where('queue', 'notifications')->first();
        $this->assertNotNull($firstAttempt);
        $this->assertSame(1, (int) $firstAttempt->attempts);
        $this->assertSame(0, DB::table('failed_jobs')->count());

        $this->travel(61)->seconds();
        $this->runNotificationWorker();
        $secondAttempt = DB::table('jobs')->where('queue', 'notifications')->first();
        $this->assertNotNull($secondAttempt);
        $this->assertSame(2, (int) $secondAttempt->attempts);
        $this->assertSame(0, DB::table('failed_jobs')->count());

        $this->travel(301)->seconds();
        $this->runNotificationWorker();
        $this->assertSame(0, DB::table('jobs')->where('queue', 'notifications')->count());
        $this->assertSame(1, DB::table('failed_jobs')->count());
    }

    public function test_access_request_submission_emails_only_verified_target_members_and_duplicate_intents_send_once(): void
    {
        Bus::fake();
        Notification::fake();
        config(['email-notifications.enabled' => true]);

        $requester = $this->member('cfim');
        $target = $this->member('chear');
        $unverifiedTarget = $this->member('chear', verified: false);
        $outsider = $this->member('cads');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'Synthetic access request',
            'purpose' => 'Fixture only.',
        ])->assertRedirect();

        $request = DocumentRequest::query()->where('created_by', $requester->id)->latest('id')->firstOrFail();
        $this->assertDatabaseHas('notification_emails', ['user_id' => $target->id]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $requester->id]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $unverifiedTarget->id]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $outsider->id]);
        Notification::assertSentTo($target, RequestReceived::class);

        $event = "document-request:{$request->id}:received:{$target->id}";
        MemberEmails::queue(
            $target,
            $event,
            'Document access request received',
            ['A document access request is awaiting your committee\'s review.'],
            route('member.requests', ['tab' => 'incoming']),
            'Review requests',
        );
        Bus::assertDispatchedTimes(SendMemberEmail::class, 1);

        $intent = DB::table('notification_emails')->where('user_id', $target->id)->firstOrFail();
        $job = Bus::dispatched(SendMemberEmail::class)->first();
        $this->assertSame((int) $intent->id, $job->emailId);
        $this->assertSame('Document access request received', $job->subject);

        $job->handle();
        $job->handle();
        Notification::assertSentToTimes($target, MemberEmailNotification::class, 1);
        $this->assertNotNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
    }

    public function test_request_decision_email_goes_to_the_registered_creator_not_the_decider(): void
    {
        Bus::fake();
        Notification::fake();
        config(['email-notifications.enabled' => true]);

        $creator = $this->member('cfim');
        $decider = $this->member('chear');
        $this->actingAs($creator)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'Synthetic decision request',
            'purpose' => 'Fixture only.',
        ])->assertRedirect();
        $request = DocumentRequest::query()->where('created_by', $creator->id)->latest('id')->firstOrFail();

        app(DocumentRequests::class)::decline($decider, $request, 'Synthetic reason.');

        $decisionKey = hash('sha256', "document-request:{$request->id}:decision:declined|{$creator->id}");
        $this->assertDatabaseHas('notification_emails', ['dedupe_key' => $decisionKey, 'user_id' => $creator->id]);
        $this->assertDatabaseMissing('notification_emails', [
            'dedupe_key' => hash('sha256', "document-request:{$request->id}:decision:declined|{$decider->id}"),
        ]);
        Bus::assertDispatchedTimes(SendMemberEmail::class, 2);
        Bus::assertDispatched(SendMemberEmail::class, fn (SendMemberEmail $job): bool => $job->subject === 'Document access request declined'
            && $job->actionUrl === route('member.requests.show', ['docRequest' => $request->id]));
    }

    public function test_document_offer_email_uses_the_existing_target_committee_audience(): void
    {
        Bus::fake();
        Notification::fake();
        config(['email-notifications.enabled' => true]);

        $offerer = $this->member('cfim');
        $target = $this->member('chear');
        $unverifiedTarget = $this->member('chear', verified: false);
        $outsider = $this->member('cads');
        $document = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $offerer->id,
            'title' => 'Synthetic offer file',
            'original_name' => 'offer.pdf',
            'stored_path' => 'offers/offer.pdf',
            'mime_type' => 'application/pdf',
            'size' => 24,
            'hash' => hash('sha256', 'offers/offer.pdf'),
            'restricted' => false,
            'status' => 'approved',
        ]);

        $this->actingAs($offerer);
        $request = request();
        $request->setLaravelSession(app('session.store'));
        $request->session()->put(CommitteeContext::SESSION_KEY, 'cfim');
        $offer = DocumentRequests::createOffer($offerer, $document, [
            'to_committee_key' => 'chear',
            'subject' => 'Synthetic offer',
        ]);

        $this->assertDatabaseHas('notification_emails', ['user_id' => $target->id]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $offerer->id]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $unverifiedTarget->id]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $outsider->id]);
        Notification::assertSentTo($target, OfferReceived::class);
        Bus::assertDispatchedTimes(SendMemberEmail::class, 1);
        $this->assertSame(DocumentRequest::KIND_OFFER, $offer->kind);
    }

    public function test_rolled_back_intent_never_dispatches_a_job(): void
    {
        Bus::fake();
        config(['email-notifications.enabled' => true]);
        $recipient = $this->member('cfim');

        try {
            DB::transaction(function () use ($recipient): void {
                MemberEmails::queue($recipient, 'rollback:event:1', 'Synthetic event', ['No send.']);
                throw new RuntimeException('Synthetic rollback.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Synthetic rollback.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('notification_emails', ['user_id' => $recipient->id]);
        Bus::assertNotDispatched(SendMemberEmail::class);
    }

    public function test_disabled_flag_suppresses_capture_and_job_processing(): void
    {
        Bus::fake();
        Notification::fake();
        $recipient = $this->member('cfim');
        MemberEmails::queue($recipient, 'disabled:event:1', 'Disabled event', ['No send.']);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $recipient->id]);
        Bus::assertNotDispatched(SendMemberEmail::class);

        config(['email-notifications.enabled' => true]);
        MemberEmails::queue($recipient, 'disabled:event:2', 'Pending event', ['No send yet.']);
        $intent = DB::table('notification_emails')->where('user_id', $recipient->id)->firstOrFail();
        config(['email-notifications.enabled' => false]);
        (new SendMemberEmail((int) $intent->id, 'Pending event', ['No send yet.']))->handle();

        Notification::assertNothingSent();
        $this->assertNull(DB::table('notification_emails')->where('id', $intent->id)->value('sent_at'));
    }

    public function test_offer_recipient_intents_roll_back_with_the_owning_offer(): void
    {
        Bus::fake();
        Notification::fake();
        config(['email-notifications.enabled' => true]);

        $offerer = $this->member('cfim');
        $target = $this->member('chear');
        $document = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $offerer->id,
            'title' => 'Synthetic offer file',
            'original_name' => 'offer.pdf',
            'stored_path' => 'offers/offer.pdf',
            'mime_type' => 'application/pdf',
            'size' => 24,
            'hash' => hash('sha256', 'offers/offer.pdf'),
            'restricted' => false,
            'status' => 'approved',
        ]);

        try {
            DB::transaction(function () use ($offerer, $document): void {
                $request = request();
                $request->setLaravelSession(app('session.store'));
                $request->session()->put(CommitteeContext::SESSION_KEY, 'cfim');
                DocumentRequests::createOffer($offerer, $document, [
                    'to_committee_key' => 'chear',
                    'subject' => 'Synthetic offer',
                ]);
                throw new RuntimeException('Synthetic rollback.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Synthetic rollback.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('document_requests', ['kind' => DocumentRequest::KIND_OFFER]);
        $this->assertDatabaseMissing('notification_emails', ['user_id' => $target->id]);
        Bus::assertNotDispatched(SendMemberEmail::class);
    }

    public function test_member_can_verify_admin_provisioned_email_without_google_oauth(): void
    {
        Notification::fake();
        config(['email-notifications.enabled' => true]);
        $member = $this->member('cfim', verified: false);
        $this->signInBound($member);

        $this->from(route('member.profile'))->post(route('member.email.verification-notification'))
            ->assertRedirect(route('member.profile'));
        Notification::assertSentTo($member, VerifyEmail::class);

        $verificationUrl = Notification::sent($member, VerifyEmail::class)->first()->toMail($member)->actionUrl;
        $this->get($verificationUrl)->assertRedirect(route('member.profile'));
        $this->assertTrue($member->fresh()->hasVerifiedEmail());
    }

    private function member(string $committee, bool $verified = true): User
    {
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
            'email_verified_at' => $verified ? now() : null,
        ]);
        UserCommitteeAssignment::query()->create([
            'user_id' => $member->id,
            'committee_key' => $committee,
            'position' => 'Member',
            'active' => true,
        ]);

        return $member;
    }

    private function signInBound(User $user): void
    {
        $this->startSession();
        $sessionId = $this->app['session']->getId();
        $user->forceFill(['active_session_id' => $sessionId])->save();
        $this->withCookie(config('session.cookie'), $sessionId)->actingAs($user);
    }
}
