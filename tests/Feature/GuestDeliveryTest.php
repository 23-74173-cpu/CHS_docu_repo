<?php

namespace Tests\Feature;

use App\Jobs\SendGuestDelivery;
use App\Mail\GuestDeliveryMail;
use App\Mail\GuestStatusMail;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\GuestDeliveries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GuestDeliveryTest extends TestCase
{
    use RefreshDatabase;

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

        $this->actingAs($officer)->get(route('guest-requests.index'))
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

        $this->get($signed($raw))->assertOk()->assertDownload('report.pdf');
        $this->assertSame(1, $grant->refresh()->download_count);
        $this->get($signed($raw))->assertForbidden();
        $this->get($signed('tampered'))->assertForbidden();

        $grant->update(['download_count' => 0, 'expires_at' => now()->subMinute()]);
        $this->get(URL::temporarySignedRoute('guest-delivery.download', now()->addHour(), ['grant' => $grant->id, 'token' => $raw]))->assertForbidden();

        $grant->update(['expires_at' => now()->addHour(), 'revoked_at' => now()]);
        $this->get($signed($raw))->assertForbidden();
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
}
