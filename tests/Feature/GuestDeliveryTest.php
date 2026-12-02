<?php

namespace Tests\Feature;

use App\Jobs\SendGuestAcknowledgement;
use App\Jobs\SendGuestDelivery;
use App\Mail\GuestAcknowledgementMail;
use App\Mail\GuestDeliveryMail;
use App\Mail\GuestStatusMail;
use App\Mail\GuestTrackingNumberAssignedMail;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\GuestDeliveryFailed;
use App\Services\GuestDeliveries;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class GuestDeliveryTest extends TestCase
{
    use ProtectedActionFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
    }

    private function officer(string $committee, string $stage, string $email): User
    {
        $user = User::factory()->create(['role' => 'member', 'committee_key' => $committee]);
        UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => $committee,
            'position' => $stage === 'review' ? 'Project Head' : 'Facilitating Officer', 'active' => true]);
        CommitteeWorkflowAuthority::create(['user_id' => $user->id, 'committee_key' => $committee, 'stage' => $stage, 'active' => true]);

        return $user->fresh();
    }

    private function approvedDocument(string $committee, User $uploader, string $path = 'approved/report.pdf'): Document
    {
        Storage::disk('documents')->put($path, '%PDF-1.4 approved fixture');
        $doc = Document::create([
            'committee_key' => $committee, 'uploaded_by' => $uploader->id, 'title' => 'Approved committee file',
            'original_name' => 'report.pdf', 'stored_path' => $path, 'mime_type' => 'application/pdf',
            'size' => 24, 'hash' => hash('sha256', $path), 'restricted' => false, 'status' => 'approved',
        ]);

        return $doc;
    }

    private function eligibleRequest(string $committee, string $email, ?User $approver = null): GuestRequest
    {
        $roster = CouncilRosterEntry::factory()->create(['email' => $email, 'committee_key' => $committee, 'active' => true]);

        return GuestRequest::factory()->create([
            'committee_key' => $committee, 'requester_email' => $email, 'email_verified' => true,
            'roster_entry_id' => $roster->id, 'eligibility_status' => 'verified',
            'status' => GuestRequest::APPROVED, 'approval_assignee_id' => $approver?->id,
        ]);
    }

    public function test_delayed_revoked_or_wrong_recipient_delivery_does_not_send_mail(): void
    {
        Queue::fake();
        Mail::fake();
        $officer = $this->officer('chear', 'approval', 'delayed@example.test');
        $doc = $this->approvedDocument('chear', $officer);
        foreach (['revoked', 'changed-email'] as $case) {
            $guest = $this->eligibleRequest('chear', $case.'@example.test', $officer);
            $attempt = app(GuestDeliveries::class)->queue($guest, $officer, $doc->id);
            $token = null;
            Queue::assertPushed(SendGuestDelivery::class, function ($job) use ($attempt, &$token): bool {
                if ($job->attemptId !== $attempt->id) {
                    return false;
                }
                $token = $job->token;

                return true;
            });
            if ($case === 'revoked') {
                $attempt->grant->update(['revoked_at' => now()]);
            } else {
                $guest->update(['requester_email' => 'replacement@example.test', 'email_confirmed_by' => $officer->id, 'email_confirmed_at' => now()]);
            }
            (new SendGuestDelivery($attempt->id, $token))->handle(app(GuestDeliveries::class));
            $this->assertSame('failed', $attempt->fresh()->status);
            $this->assertNull($guest->fresh()->delivered_at);
        }
        Mail::assertNothingSent();
    }

    public function test_cads_receipt_cannot_fulfill_before_approval_and_expiry_is_visible(): void
    {
        Queue::fake();
        $secretary = User::factory()->create(['role' => 'member', 'committee_key' => 'cads', 'position' => 'Secretary General']);
        $guest = $this->eligibleRequest('cads', 'pending-tracking@example.test');
        $guest->update(['status' => 'pending_review', 'tracking_number' => 'CADS-PENDING']);
        $this->actingAs($secretary)->post(route('guest-requests.invite-receipt', $guest))->assertForbidden();
        Queue::assertNotPushed(SendGuestAcknowledgement::class);
        $guest->update(['status' => 'approved', 'ack_token_hash' => hash('sha256', str_repeat('a', 64)),
            'ack_sent_at' => now()->subDays(2), 'delivered_at' => now()->subDays(2), 'ack_expires_at' => now()->subDay()]);
        $this->assertSame('Receipt link expired or revoked — contact committee', $guest->fresh()->lifecycleLabel());
    }

    public function test_signed_import_through_review_delivery_download_and_receipt_for_all_guest_modes(): void
    {
        config(['guest_forms.accept_new_intake' => true]);
        Queue::fake();
        Mail::fake();
        Notification::fake();
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $email = 'integrated-'.$committee.'@example.test';
            $reviewer = $this->officer($committee, 'review', 'review-'.$committee.'@example.test');
            $approver = $this->officer($committee, 'approval', 'approve-'.$committee.'@example.test');
            CouncilRosterEntry::factory()->create(['committee_key' => $committee, 'email' => $email, 'active' => true]);
            $secret = hash('sha256', 'synthetic-integration-'.$committee);
            config(['guest_forms.forms.'.$committee => ['id' => 'integration-'.$committee, 'secret' => $secret, 'verified_email' => true]]);
            $raw = json_encode(['google_response_id' => 'integration-'.$committee, 'requester_name' => 'Synthetic guest', 'requester_email' => $email,
                'email_verified' => true, 'request_type' => 'document', 'details' => 'Synthetic end-to-end request', 'submitted_at' => now()->toIso8601String()]);
            $timestamp = time();
            $this->call('POST', '/api/integrations/google-forms/import', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_UIM_FORM_ID' => 'integration-'.$committee, 'HTTP_X_UIM_TIMESTAMP' => (string) $timestamp,
                'HTTP_X_UIM_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$raw, $secret)], $raw)->assertOk();
            $guest = GuestRequest::where('google_response_id', 'integration-'.$committee)->firstOrFail();
            $this->assertTrue($guest->deliveryEligible());
            $route = route('guest-requests.transition', $guest);
            $this->actingAs($reviewer)->post($route, ['action' => 'claim'])->assertRedirect()->assertSessionHasNoErrors();
            $this->post($route, ['action' => 'forward', 'notes' => 'Independent review completed', 'approval_assignee_id' => $approver->id])->assertRedirect()->assertSessionHasNoErrors();
            $this->actingAs($approver)->post($route, ['action' => 'approve', 'notes' => 'Approved'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('approved', $guest->fresh()->status);
            $this->assertNull($guest->fresh()->fulfilled_at);
            $receiptUrl = null;
            if ($committee === 'cads') {
                $secretary = User::factory()->create(['role' => 'member', 'committee_key' => 'cads', 'position' => 'Secretariat']);
                $this->actingAs($secretary)->post($route, ['action' => 'assign_tracking_number', 'tracking_number' => 'CADS-INTEGRATION'])->assertRedirect()->assertSessionHasNoErrors();
                Mail::assertQueued(GuestTrackingNumberAssignedMail::class);
                $this->post(route('guest-requests.invite-receipt', $guest))->assertRedirect()->assertSessionHasNoErrors();
                $job = collect(Queue::pushed(SendGuestAcknowledgement::class))->first(fn ($job) => $job->requestId === $guest->id);
                $job->handle(app(GuestDeliveries::class));
                Mail::assertSent(GuestAcknowledgementMail::class, function ($mail) use ($guest, &$receiptUrl): bool {
                    if ($mail->reference !== $guest->reference) {
                        return false;
                    }
                    $receiptUrl = $mail->acknowledgementUrl;

                    return true;
                });
                $this->assertSame(0, $guest->deliveryGrants()->count());
            } else {
                $doc = $this->approvedDocument($committee, $approver);
                $this->post(route('guest-requests.deliver', $guest), ['document_id' => $doc->id])->assertRedirect()->assertSessionHasNoErrors();
                $attempt = $guest->deliveryAttempts()->firstOrFail();
                $job = collect(Queue::pushed(SendGuestDelivery::class))->first(fn ($job) => $job->attemptId === $attempt->id);
                $job->handle(app(GuestDeliveries::class));
                $download = null;
                Mail::assertSent(GuestDeliveryMail::class, function ($mail) use ($guest, &$receiptUrl, &$download): bool {
                    if ($mail->reference !== $guest->reference) {
                        return false;
                    }
                    $receiptUrl = $mail->acknowledgementUrl;
                    $download = $mail->downloadUrl;

                    return true;
                });
                $this->get($download)->assertOk();
                $this->assertSame(1, $attempt->grant->fresh()->download_count);
            }
            $this->assertNotNull($guest->fresh()->delivered_at);
            $this->get($receiptUrl)->assertOk();
            $this->assertNull($guest->fresh()->fulfilled_at);
            $this->post($receiptUrl)->assertOk();
            $this->assertNotNull($guest->fresh()->fulfilled_at);
            $this->post($receiptUrl)->assertForbidden();
        }
    }

    public function test_delivery_history_displays_philippine_time(): void
    {
        $officer = $this->officer('chear', 'approval', 'timezone-officer@example.test');
        $request = $this->eligibleRequest('chear', 'timezone-requester@example.test', $officer);
        $grant = GuestDeliveryGrant::factory()->create(['guest_request_id' => $request->id]);
        foreach ([
            ['status' => 'queued', 'queued_at' => '2026-10-16 15:45:00'],
            ['status' => 'sent', 'queued_at' => '2026-10-16 15:45:00', 'sent_at' => '2026-10-16 16:05:00'],
            ['status' => 'failed', 'queued_at' => '2026-10-16 15:45:00', 'failed_at' => '2026-10-16 17:10:00'],
        ] as $attempt) {
            GuestDeliveryAttempt::factory()->create([
                'guest_delivery_grant_id' => $grant->id,
                'guest_request_id' => $request->id,
                ...$attempt,
            ]);
        }

        $this->actingAs($officer)->get(route('guest-requests.show', $request))
            ->assertOk()
            ->assertSee('Oct 16, 2026 11:45 PM PHT')
            ->assertSee('Oct 17, 2026 12:05 AM PHT')
            ->assertSee('Oct 17, 2026 1:10 AM PHT');
    }

    public function test_authorized_delivery_queues_sends_and_tracks_attempt(): void
    {
        Queue::fake();
        Mail::fake();
        $officer = $this->officer('cfim', 'approval', 'fo@example.test');
        $doc = $this->approvedDocument('cfim', $officer);
        $guest = $this->eligibleRequest('cfim', 'requester@example.test', $officer);
        $this->actingAs($officer)->get(route('guest-requests.show', $guest))
            ->assertOk()
            ->assertSee('Fulfillment and delivery', false)
            ->assertSee('Approved committee document', false)
            ->assertSee('private, expiring download link by email', false);

        $this->actingAs($officer)->post(route('guest-requests.deliver', $guest), ['document_id' => $doc->id])->assertRedirect();
        $attempt = GuestDeliveryAttempt::firstOrFail();
        $this->assertSame('queued', $attempt->status);
        $this->assertSame(64, strlen($attempt->grant->token_hash));
        $this->assertDatabaseHas('guest_request_activities', ['guest_request_id' => $guest->id, 'actor_id' => $officer->id, 'action' => 'delivery_queued']);

        $token = null;
        Queue::assertPushed(SendGuestDelivery::class, function (SendGuestDelivery $job) use (&$token, $attempt): bool {
            $token = $job->token;

            return $job->attemptId === $attempt->id;
        });

        (new SendGuestDelivery($attempt->id, $token))->handle(app(GuestDeliveries::class));
        $this->assertSame('sent', $attempt->refresh()->status);
        $this->assertNotNull($attempt->sent_at);
        Mail::assertSent(GuestDeliveryMail::class, fn (GuestDeliveryMail $mail): bool => $mail->hasTo('requester@example.test'));
        $this->assertDatabaseHas('guest_request_activities', ['guest_request_id' => $guest->id, 'action' => 'delivery_sent']);
    }

    public function test_delivery_authorization_is_strict(): void
    {
        $officer = $this->officer('cfim', 'approval', 'fo2@example.test');
        $doc = $this->approvedDocument('cfim', $officer);
        $guest = $this->eligibleRequest('cfim', 'requester@example.test', $officer);
        $url = route('guest-requests.deliver', $guest);

        // Guests cannot reach delivery at all.
        $this->post($url, ['document_id' => $doc->id])->assertRedirect('/login');
        $this->get(route('guest-requests.index'))->assertRedirect('/login');

        // Regular members, unassigned users, executives, and other committees fail.
        $this->actingAs(User::factory()->create(['role' => 'member', 'committee_key' => 'cfim']))
            ->post($url, ['document_id' => $doc->id])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'member', 'committee_key' => null]))
            ->post($url, ['document_id' => $doc->id])->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'admin_role' => 'executive', 'admin_position' => 'president']))
            ->post($url, ['document_id' => $doc->id])->assertNotFound();
        $other = $this->officer('cads', 'approval', 'other@example.test');
        $this->actingAs($other)->post($url, ['document_id' => $doc->id])->assertNotFound();

        // Unverified requesters, restricted, foreign, and draft documents fail.
        $guest->update(['email_verified' => false, 'roster_entry_id' => null, 'eligibility_status' => 'unverified', 'email_confirmed_by' => null, 'email_confirmed_at' => null]);
        $this->actingAs($officer)->post($url, ['document_id' => $doc->id])->assertStatus(422);
        $guest->update(['email_verified' => true, 'eligibility_status' => 'verified', 'roster_entry_id' => CouncilRosterEntry::where('email', 'requester@example.test')->where('committee_key', 'cfim')->value('id')]);
        $doc->update(['restricted' => true]);
        $this->actingAs($officer)->post($url, ['document_id' => $doc->id])->assertForbidden();
        $doc->update(['restricted' => false, 'committee_key' => 'chear']);
        $this->actingAs($officer)->post($url, ['document_id' => $doc->id])->assertForbidden();
        $doc->update(['committee_key' => 'cfim', 'status' => 'draft']);
        $this->actingAs($officer)->post($url, ['document_id' => $doc->id])->assertForbidden();
    }

    public function test_duplicate_active_delivery_is_rejected(): void
    {
        Queue::fake();
        $officer = $this->officer('cfim', 'approval', 'fo3@example.test');
        $doc = $this->approvedDocument('cfim', $officer, 'approved/again.pdf');
        $guest = $this->eligibleRequest('cfim', 'requester@example.test', $officer);
        $url = route('guest-requests.deliver', $guest);

        $this->actingAs($officer)->post($url, ['document_id' => $doc->id])->assertRedirect();
        $this->actingAs($officer)->post($url, ['document_id' => $doc->id])->assertSessionHasErrors('delivery');
        $this->assertSame(1, $guest->deliveryGrants()->count());
    }

    public function test_failed_delivery_records_generic_error_and_retries_once(): void
    {
        Queue::fake();
        Mail::fake();
        $officer = $this->officer('cfim', 'approval', 'fo4@example.test');
        $doc = $this->approvedDocument('cfim', $officer, 'approved/retry.pdf');
        $guest = $this->eligibleRequest('cfim', 'requester@example.test', $officer);
        $this->actingAs($officer)->post(route('guest-requests.deliver', $guest), ['document_id' => $doc->id])->assertRedirect();
        $attempt = GuestDeliveryAttempt::firstOrFail();

        $token = null;
        Queue::assertPushed(SendGuestDelivery::class, function (SendGuestDelivery $job) use (&$token): bool {
            $token = $job->token;

            return true;
        });

        // Eligibility lapses before the worker runs: generic failure, no secrets.
        $guest->rosterEntry->update(['active' => false]);
        (new SendGuestDelivery($attempt->id, $token))->handle(app(GuestDeliveries::class));
        $attempt->refresh();
        $this->assertSame('failed', $attempt->status);
        $this->assertNotNull($attempt->failed_at);
        $this->assertStringNotContainsString($token, (string) $attempt->error_message);
        Mail::assertNotSent(GuestDeliveryMail::class);

        // Retry revokes the failed grant and queues a fresh attempt.
        $guest->rosterEntry->update(['active' => true]);
        $this->actingAs($officer)->post(route('guest-requests.deliver', $guest), [
            'document_id' => $doc->id, 'retry_attempt_id' => $attempt->id,
        ])->assertRedirect();
        $this->assertNotNull($attempt->grant->refresh()->revoked_at);
        $this->assertSame(2, $guest->deliveryAttempts()->count());
        $this->assertDatabaseHas('guest_request_activities', ['guest_request_id' => $guest->id, 'action' => 'delivery_retried']);

        // A retry cannot be retried again.
        $this->actingAs($officer)->post(route('guest-requests.deliver', $guest), [
            'document_id' => $doc->id, 'retry_attempt_id' => $attempt->id,
        ])->assertSessionHasErrors('delivery');
    }

    public function test_signed_download_enforces_expiry_limit_revocation_and_token(): void
    {
        $officer = $this->officer('cfim', 'approval', 'fo5@example.test');
        $doc = $this->approvedDocument('cfim', $officer, 'approved/signed.pdf');
        $guest = $this->eligibleRequest('cfim', 'requester@example.test', $officer);
        $raw = bin2hex(random_bytes(32));
        $grant = GuestDeliveryGrant::factory()->create([
            'guest_request_id' => $guest->id, 'document_id' => $doc->id,
            'recipient_email' => 'requester@example.test', 'token_hash' => hash('sha256', $raw),
            'expires_at' => now()->addHour(), 'download_limit' => 1,
        ]);
        $signed = fn (string $token): string => URL::temporarySignedRoute('guest-delivery.download', $grant->expires_at, ['grant' => $grant->id, 'token' => $token]);

        $this->get($signed('tampered'))->assertForbidden();
        $this->assertSame(0, $grant->refresh()->download_count);
        $this->assertSame(0, $guest->activities()->where('action', 'delivery_downloaded')->count());

        $this->get($signed($raw))->assertOk()->assertDownload('report.pdf');
        $this->assertSame(1, $grant->refresh()->download_count);
        $this->get($signed($raw))->assertForbidden();

        $grant->update(['download_count' => 0, 'expires_at' => now()->subMinute()]);
        $this->get(URL::temporarySignedRoute('guest-delivery.download', now()->addHour(), ['grant' => $grant->id, 'token' => $raw]))->assertForbidden();

        $grant->update(['expires_at' => now()->addHour(), 'revoked_at' => now()]);
        $this->get($signed($raw))->assertForbidden();
    }

    public function test_expired_and_revoked_guest_grants_reject_direct_download_without_audit_or_count_changes(): void
    {
        $officer = $this->officer('cfim', 'approval', 'guest-revoke-audit@example.test');
        $document = $this->approvedDocument('cfim', $officer, 'approved/revocation-audit.pdf');
        $guest = $this->eligibleRequest('cfim', 'revocation-audit@example.test', $officer);
        $rawToken = bin2hex(random_bytes(32));
        $grant = GuestDeliveryGrant::factory()->create([
            'guest_request_id' => $guest->id,
            'document_id' => $document->id,
            'recipient_email' => $guest->requester_email,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => now()->addHour(),
            'download_count' => 0,
            'download_limit' => 3,
        ]);
        $signedUrl = fn (): string => URL::temporarySignedRoute(
            'guest-delivery.download',
            now()->addHour(),
            ['grant' => $grant->id, 'token' => $rawToken],
        );
        $snapshot = fn (): array => [
            'grant' => $grant->fresh()->getAttributes(),
            'activities' => DB::table('guest_request_activities')
                ->where('guest_request_id', $guest->id)
                ->orderBy('id')
                ->get()
                ->map(fn (object $activity): array => (array) $activity)
                ->all(),
        ];

        $grant->update(['expires_at' => now()->subMinute()]);
        $beforeExpiredAttempt = $snapshot();
        $this->get($signedUrl())->assertForbidden();
        $this->assertSame($beforeExpiredAttempt, $snapshot());

        $grant->update(['expires_at' => now()->addHour()]);
        // Revoking a guest delivery is protected: bound session plus the officer's proof.
        $this->signInBound($officer)
            ->post(route('guest-requests.revoke', [$guest, $grant]), ['reason' => 'Wrong file selected', 'actor_password' => 'password'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($grant->fresh()->revoked_at);
        $revocationActivity = DB::table('guest_request_activities')
            ->where('guest_request_id', $guest->id)
            ->where('action', 'delivery_revoked')
            ->first();
        $this->assertNotNull($revocationActivity);
        $this->assertSame($officer->id, (int) $revocationActivity->actor_id);
        $this->assertSame('Wrong file selected', $revocationActivity->notes);

        $beforeRevokedAttempt = $snapshot();
        $this->get($signedUrl())->assertForbidden();
        $this->assertSame($beforeRevokedAttempt, $snapshot());
    }

    public function test_status_changes_email_recipient_safe_updates(): void
    {
        Mail::fake();
        $reviewer = $this->officer('cfim', 'review', 'rev6@example.test');
        $approver = $this->officer('cfim', 'approval', 'app6@example.test');
        $guest = GuestRequest::factory()->create(['committee_key' => 'cfim', 'requester_email' => 'requester@example.test']);
        $url = route('guest-requests.transition', $guest);

        $this->actingAs($reviewer)->post($url, ['action' => 'claim'])->assertRedirect();
        $this->actingAs($reviewer)->post($url, ['action' => 'forward', 'notes' => 'Looks good', 'approval_assignee_id' => $approver->id])->assertRedirect();
        $this->actingAs($approver)->post($url, ['action' => 'approve', 'notes' => 'Approved'])->assertRedirect();
        Mail::assertQueued(GuestStatusMail::class, function (GuestStatusMail $mail): bool {
            return $mail->hasTo('requester@example.test') && $mail->reference === GuestRequest::first()->reference && $mail->status === 'approved' && $mail->notes === null;
        });

        $guest2 = GuestRequest::factory()->create(['committee_key' => 'cfim', 'requester_email' => 'other@example.test']);
        $this->actingAs($reviewer)->post(route('guest-requests.transition', $guest2), ['action' => 'claim'])->assertRedirect();
        $this->actingAs($reviewer)->post(route('guest-requests.transition', $guest2), ['action' => 'reject', 'notes' => 'Out of scope'])->assertRedirect();
        Mail::assertQueued(GuestStatusMail::class, function (GuestStatusMail $mail): bool {
            return $mail->hasTo('other@example.test') && $mail->status === 'rejected' && $mail->notes === 'Out of scope';
        });
    }

    public function test_guest_receipt_is_separate_expiring_explicit_and_single_use_for_document_modes(): void
    {
        Queue::fake();
        Mail::fake();
        foreach (['cfim', 'chear'] as $committee) {
            $officer = $this->officer($committee, 'approval', 'ack-'.$committee.'@example.test');
            $doc = $this->approvedDocument($committee, $officer, 'ack/'.$committee.'.pdf');
            $guest = $this->eligibleRequest($committee, 'ack-guest-'.$committee.'@example.test', $officer);
            $attempt = app(GuestDeliveries::class)->queue($guest, $officer, $doc->id);
            $this->assertNull($guest->fresh()->delivered_at);
            $token = null;
            Queue::assertPushed(SendGuestDelivery::class, function ($job) use ($attempt, &$token) {
                if ($job->attemptId === $attempt->id) {
                    $token = $job->token;

                    return true;
                }

                return false;
            });
            (new SendGuestDelivery($attempt->id, $token))->handle(app(GuestDeliveries::class));
            $url = null;
            Mail::assertSent(GuestDeliveryMail::class, function ($mail) use ($guest, &$url) {
                if ($mail->reference === $guest->reference) {
                    $url = $mail->acknowledgementUrl;

                    return true;
                }

                return false;
            });
            $this->assertNotNull($guest->fresh()->delivered_at);
            $this->assertNull($guest->fresh()->fulfilled_at);
            $this->get($url)->assertOk()->assertSee('Confirm receipt')->assertDontSee($guest->requester_email);
            $this->assertNull($guest->fresh()->fulfilled_at); // GET/email scanners cannot confirm.
            $this->post($url)->assertOk()->assertSee('Receipt confirmed');
            $this->assertNotNull($guest->fresh()->fulfilled_at);
            $this->post($url)->assertForbidden();
            $this->assertArrayNotHasKey('ack_token_hash', $guest->fresh()->toArray());
        }
    }

    public function test_revocation_and_expiry_invalidate_receipt_without_deleting_files(): void
    {
        Queue::fake();
        Mail::fake();
        $officer = $this->officer('chear', 'approval', 'revoke@example.test');
        $doc = $this->approvedDocument('chear', $officer);
        $guest = $this->eligibleRequest('chear', 'revoke-guest@example.test', $officer);
        $attempt = app(GuestDeliveries::class)->queue($guest, $officer, $doc->id);
        $this->signInBound($officer)->post(route('guest-requests.revoke', [$guest, $attempt->grant]), ['reason' => 'Wrong file selected', 'actor_password' => 'password'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($attempt->grant->fresh()->revoked_at);
        $this->artisan('guest-deliveries:expire')->assertSuccessful();
        $this->artisan('guest-deliveries:expire')->assertSuccessful();
        Storage::disk('documents')->assertExists($doc->stored_path);
    }

    public function test_repeated_job_failure_is_notified_once_without_secrets(): void
    {
        Queue::fake();
        Notification::fake();
        $officer = $this->officer('cfim', 'approval', 'failure@example.test');
        $doc = $this->approvedDocument('cfim', $officer);
        $guest = $this->eligibleRequest('cfim', 'failed-guest@example.test', $officer);
        $attempt = app(GuestDeliveries::class)->queue($guest, $officer, $doc->id);
        $job = new SendGuestDelivery($attempt->id, 'unexposed-token');
        $job->failed(new \RuntimeException('secret-provider-url'));
        $job->failed(new \RuntimeException('secret-provider-url'));
        $this->assertSame(1, $guest->activities()->where('action', 'delivery_failed')->count());
        Notification::assertSentToTimes($officer, GuestDeliveryFailed::class, 1);
        $this->assertNull($guest->fresh()->delivered_at);
    }

    public function test_guest_recovery_is_reasoned_configured_and_executive_read_only(): void
    {
        $guest = GuestRequest::factory()->create(['committee_key' => 'cfim', 'status' => 'corrections_requested']);
        $reviewer = $this->officer('cfim', 'review', 'recover@example.test');
        $executive = User::factory()->create(['role' => 'admin', 'admin_role' => 'executive']);
        $payload = ['stage' => 'review', 'user_id' => $reviewer->id, 'reason' => 'Resume after corrections'];
        $this->actingAs($executive)->post(route('guest-requests.recover', $guest), $payload)->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);
        $this->actingAs($admin)->post(route('guest-requests.recover', $guest), $payload)->assertRedirect();
        $this->assertSame('pending_review', $guest->fresh()->status);
        $this->assertSame($reviewer->id, $guest->fresh()->reviewer_id);
        $this->assertSame(1, $guest->activities()->where('action', 'review_reassigned')->count());
    }

    public function test_cads_tracking_requires_its_own_explicit_receipt_and_never_document_delivery(): void
    {
        Queue::fake();
        Mail::fake();
        $secretary = User::factory()->create(['role' => 'member', 'committee_key' => 'cads', 'position' => 'Secretary General']);
        $guest = $this->eligibleRequest('cads', 'tracking-ack@example.test');
        $this->actingAs($secretary)->post(route('guest-requests.transition', $guest), ['action' => 'assign_tracking_number', 'tracking_number' => 'CADS-ACK-TEST'])->assertRedirect();
        $this->assertNull($guest->fresh()->fulfilled_at);
        $this->post(route('guest-requests.invite-receipt', $guest))->assertRedirect();
        $token = null;
        Queue::assertPushed(SendGuestAcknowledgement::class, function ($job) use (&$token) {
            $token = $job->token;

            return true;
        });
        (new SendGuestAcknowledgement($guest->id, $token))->handle(app(GuestDeliveries::class));
        $url = null;
        Mail::assertSent(GuestAcknowledgementMail::class, function ($mail) use (&$url) {
            $url = $mail->acknowledgementUrl;

            return true;
        });
        $this->assertNotNull($guest->fresh()->delivered_at);
        $this->assertNull($guest->fresh()->fulfilled_at);
        $this->assertSame(0, $guest->deliveryGrants()->count());
        $this->get($url)->assertOk();
        $this->post($url)->assertOk();
        $this->assertNotNull($guest->fresh()->fulfilled_at);
        $this->assertDatabaseHas('guest_request_activities', ['guest_request_id' => $guest->id, 'action' => 'guest_acknowledged', 'actor_id' => null]);
    }

    public function test_receipt_cannot_be_guessed_expired_or_used_after_revocation_or_eligibility_loss(): void
    {
        Queue::fake();
        Mail::fake();
        $officer = $this->officer('chear', 'approval', 'negative-ack@example.test');
        $guest = $this->eligibleRequest('chear', 'negative-guest@example.test', $officer);
        $doc = $this->approvedDocument('chear', $officer);
        $attempt = app(GuestDeliveries::class)->queue($guest, $officer, $doc->id);
        $token = null;
        Queue::assertPushed(SendGuestDelivery::class, function ($job) use (&$token) {
            $token = $job->token;

            return true;
        });
        (new SendGuestDelivery($attempt->id, $token))->handle(app(GuestDeliveries::class));
        $url = null;
        Mail::assertSent(GuestDeliveryMail::class, function ($mail) use (&$url) {
            $url = $mail->acknowledgementUrl;

            return true;
        });
        $this->get(route('guest-receipt.show', $guest))->assertForbidden();
        $this->post(URL::temporarySignedRoute('guest-receipt.show', now()->addHour(), ['guestRequest' => $guest->id, 'token' => str_repeat('0', 64)]))->assertForbidden();
        $this->post(str_replace('token=', 'wrong=', $url))->assertForbidden();
        $guest->rosterEntry->update(['active' => false]);
        $this->post($url)->assertForbidden();
        $guest->rosterEntry->update(['active' => true]);
        $attempt->grant->update(['revoked_at' => now()]);
        $this->post($url)->assertForbidden();
        $attempt->grant->update(['revoked_at' => null]);
        $this->travel(2)->days();
        $this->post($url)->assertForbidden();
        $this->artisan('guest-deliveries:expire')->assertSuccessful();
        $this->artisan('guest-deliveries:expire')->assertSuccessful();
        $this->assertSame(1, $guest->activities()->where('action', 'delivery_expired')->count());
        $this->assertSame(1, $guest->activities()->where('action', 'receipt_link_expired')->count());
        $this->assertNull($guest->fresh()->fulfilled_at);
        Storage::disk('documents')->assertExists($doc->stored_path);
    }

    public function test_retired_legacy_delivery_refuses_new_grants_without_touching_existing_ones(): void
    {
        Queue::fake();
        $officer = $this->officer('chear', 'approval', 'retired@example.test');
        $doc = $this->approvedDocument('chear', $officer);
        $guest = $this->eligibleRequest('chear', 'retired@example.test', $officer);

        config(['guest_forms.legacy_delivery_enabled' => false]);

        try {
            app(GuestDeliveries::class)->queue($guest, $officer, $doc->id);
            $this->fail('A retired delivery path accepted a new grant.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('delivery', $exception->errors());
        }

        $this->assertDatabaseCount('guest_delivery_grants', 0);
        $this->assertDatabaseCount('guest_delivery_attempts', 0);
        Queue::assertNothingPushed();
    }
}
