<?php

namespace Tests\Feature;

use App\Mail\CommitteeRequestDecisionMail;
use App\Models\CommitteeImportReceipt;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\DashboardMetrics;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class CommitteeImportTest extends TestCase
{
    use ProtectedActionFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        config(['guest_forms.forms.cfim' => ['id' => 'simulated-cfim', 'secret' => str_repeat('f', 32),
            'verified_email' => true, 'pipeline' => 'committee']]);
    }

    private function payload(): array
    {
        return ['google_response_id' => 'simulated-response', 'requester_name' => 'Fixture Requester',
            'requester_email' => 'Fixture.Requester@Example.test', 'email_verified' => true,
            'request_type' => 'Fund request', 'details' => 'Simulated CBRRS financial request.',
            'submitted_at' => now()->subMinute()->toIso8601String()];
    }

    private function import(array $data, ?int $timestamp = null, ?string $secret = null, string $form = 'simulated-cfim')
    {
        $raw = json_encode($data);
        $timestamp ??= time();

        return $this->call('POST', '/api/integrations/google-forms/import', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_UIM_FORM_ID' => $form, 'HTTP_X_UIM_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_UIM_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$raw, $secret ?? str_repeat('f', 32)),
        ], $raw);
    }

    private function adviser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
            'admin_position' => null,
        ]);
    }

    private function workflowMember(string $email, string $position): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
            'position' => $position,
        ]);
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => 'cfim',
            'position' => $position,
            'active' => true,
        ]);

        return $user;
    }

    private function configureWorkflowAuthorities(User $reviewer, User $approver): void
    {
        // Changing workflow authorities is protected: session-bound adviser plus fresh proof
        // (the factory's default password).
        $this->signInBound($this->adviser())
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
                'committee_key' => 'cfim',
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ])
            ->assertRedirect();
    }

    public function test_final_decision_emails_the_imported_requester(): void
    {
        Mail::fake();
        $reviewer = $this->workflowMember('cfim-reviewer@example.test', 'Project Head');
        $approver = $this->workflowMember('cfim-approver@example.test', 'Facilitating Officer');
        $this->configureWorkflowAuthorities($reviewer, $approver);

        $this->import($this->payload())->assertOk();
        $request = CommitteeRequest::sole();

        $this->actingAs($reviewer)->post(route('member.committee-requests.claim', $request))->assertRedirect();
        $this->actingAs($reviewer)->post(route('member.committee-requests.review.complete', $request), [
            'approval_assignee_id' => $approver->id,
            'review_note' => 'Reviewed for final approval.',
            'recommendation' => 'approve',
        ])->assertRedirect();
        $this->actingAs($approver)->post(route('member.committee-requests.decide', $request), [
            'status' => CommitteeRequest::STATUS_DECLINED,
            'response_note' => 'Budget line missing from the request.',
        ])->assertRedirect();

        $this->assertSame(CommitteeRequest::STATUS_DECLINED, $request->fresh()->status);

        Mail::assertQueued(CommitteeRequestDecisionMail::class, function (CommitteeRequestDecisionMail $mail) use ($request): bool {
            return $mail->hasTo('fixture.requester@example.test')
                && $mail->reference === $request->reference()
                && $mail->status === CommitteeRequest::STATUS_DECLINED
                && $mail->notes === 'Budget line missing from the request.';
        });

        $rendered = (new CommitteeRequestDecisionMail(CommitteeRequest::STATUS_DECLINED, $request->reference(), 'Budget line missing from the request.'))->render();
        $this->assertStringContainsString($request->reference(), $rendered);
        $this->assertStringContainsString('Budget line missing from the request.', $rendered);
    }

    public function test_emergency_override_emails_the_imported_requester(): void
    {
        Mail::fake();
        $this->import($this->payload())->assertOk();
        $request = CommitteeRequest::sole();
        $adviser = $this->adviser();

        $this->actingAs($adviser)->post(route('admin.committee-requests.override', $request), [
            'status' => CommitteeRequest::STATUS_APPROVED,
            'reason' => 'Emergency approval issued during the break period.',
            'confirmed' => true,
        ])->assertRedirect();

        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->fresh()->status);
        $overrideEvent = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_APPROVAL_OVERRIDE)
            ->sole();
        $this->assertSame($adviser->id, $overrideEvent->user_id);
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $overrideEvent->meta['status']);
        $this->assertSame('Emergency approval issued during the break period.', $overrideEvent->meta['reason']);
        $this->assertSame(0, $request->activities()->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)->count());

        Mail::assertQueued(CommitteeRequestDecisionMail::class, function (CommitteeRequestDecisionMail $mail) use ($request): bool {
            return $mail->hasTo('fixture.requester@example.test')
                && $mail->reference === $request->reference()
                && $mail->status === CommitteeRequest::STATUS_APPROVED
                && $mail->notes === null;
        });
    }

    public function test_internal_requests_do_not_send_a_decision_email(): void
    {
        Mail::fake();
        $submitter = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $reviewer = $this->workflowMember('cfim-reviewer@example.test', 'Project Head');
        $approver = $this->workflowMember('cfim-approver@example.test', 'Facilitating Officer');
        $this->configureWorkflowAuthorities($reviewer, $approver);

        $request = CommitteeRequest::factory()->create(['created_by' => $submitter->id]);

        $this->actingAs($reviewer)->post(route('member.committee-requests.claim', $request))->assertRedirect();
        $this->actingAs($reviewer)->post(route('member.committee-requests.review.complete', $request), [
            'approval_assignee_id' => $approver->id,
            'review_note' => 'Reviewed.',
            'recommendation' => 'approve',
        ])->assertRedirect();
        $this->actingAs($approver)->post(route('member.committee-requests.decide', $request), [
            'status' => CommitteeRequest::STATUS_APPROVED,
        ])->assertRedirect();

        Mail::assertNothingQueued();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
    }

    public function test_signed_cfim_import_creates_imported_request_and_is_idempotent(): void
    {
        $payload = $this->payload();
        $response = $this->import($payload)->assertOk()->assertJsonPath('status', 'pending')->assertJsonPath('duplicate', false);

        $request = CommitteeRequest::sole();
        $this->assertSame('CR-'.$request->id, $response->json('reference'));
        $this->assertSame('cfim', $request->committee_key);
        $this->assertSame(CommitteeRequest::KIND_FUNDS, $request->kind);
        $this->assertSame(CommitteeRequest::SOURCE_IMPORTED, $request->source);
        $this->assertSame(CommitteeRequest::STATUS_PENDING, $request->status);
        $this->assertSame(CommitteeRequest::STAGE_SUBMITTED, $request->workflow_stage);
        $this->assertNull($request->created_by);
        $this->assertSame('Fixture Requester', $request->requester_name);
        $this->assertSame('fixture.requester@example.test', $request->requester_email);
        $this->assertSame('simulated-cfim', $request->external_form_id);
        $this->assertSame('simulated-response', $request->external_response_id);
        $this->assertSame('Fund request', $request->subject);
        $this->assertSame('Simulated CBRRS financial request.', $request->payload['description']);
        $this->assertSame('Fixture Requester', $request->payload['requesting_officer']);

        $this->assertDatabaseHas('committee_import_receipts', ['committee_request_id' => $request->id]);
        $this->assertDatabaseHas('committee_request_activities', ['committee_request_id' => $request->id, 'action' => 'submitted', 'user_id' => null]);

        $this->import($payload, time() + 1)->assertOk()->assertJsonPath('status', 'pending')
            ->assertJsonPath('duplicate', true)->assertJsonPath('reference', $response->json('reference'));
        $this->assertDatabaseCount('committee_requests', 1);
        $this->assertDatabaseCount('committee_import_receipts', 1);
        $this->assertDatabaseCount('committee_request_activities', 1);
    }

    public function test_persistent_receipt_rejects_replay_without_matching_request(): void
    {
        $data = $this->payload();
        $time = time();
        $signature = hash_hmac('sha256', $time.'.'.json_encode($data), str_repeat('f', 32));
        CommitteeImportReceipt::factory()->create(['signature_hash' => hash('sha256', 'simulated-cfim.'.$signature)]);
        $this->import($data, $time)->assertStatus(409);
        $this->assertDatabaseMissing('committee_requests', ['external_response_id' => 'simulated-response']);
    }

    public function test_forms_without_committee_pipeline_still_create_guest_requests(): void
    {
        config(['guest_forms.forms.chear' => ['id' => 'simulated-chear', 'secret' => str_repeat('e', 32), 'verified_email' => false]]);
        $this->import($this->payload(), secret: str_repeat('e', 32), form: 'simulated-chear')->assertOk();
        $this->assertSame(0, CommitteeRequest::count());
        $this->assertDatabaseHas('guest_requests', ['committee_key' => 'chear', 'google_response_id' => 'simulated-response', 'status' => 'pending_review']);
        $this->assertStringStartsWith('UIM-', GuestRequest::sole()->reference);
    }

    public function test_cads_keeps_the_guest_pipeline(): void
    {
        config(['guest_forms.forms.cads' => ['id' => 'simulated-cads', 'secret' => str_repeat('d', 32), 'verified_email' => false]]);
        $this->import($this->payload(), secret: str_repeat('d', 32), form: 'simulated-cads')
            ->assertOk()->assertJsonPath('duplicate', false);
        $this->assertDatabaseCount('committee_requests', 0);
        $this->assertSame('cads', GuestRequest::sole()->committee_key);
        $this->assertStringStartsWith('UIM-', GuestRequest::sole()->reference);
    }

    public function test_historical_import_completes_workflow_without_reimport_reset_or_extra_mail(): void
    {
        Mail::fake();
        $reviewer = $this->workflowMember('history-reviewer@example.test', 'Project Head');
        $approver = $this->workflowMember('history-approver@example.test', 'Facilitating Officer');
        $ordinary = $this->workflowMember('history-member@example.test', 'Member');
        $this->configureWorkflowAuthorities($reviewer, $approver);
        $payload = [...$this->payload(), 'submitted_at' => now()->subYear()->toIso8601String()];
        $this->import($payload)->assertOk();
        Mail::assertNothingQueued();
        $request = CommitteeRequest::sole();
        $this->assertSame($payload['submitted_at'], $request->payload['submitted_at']);
        $this->actingAs($ordinary)->post(route('member.committee-requests.claim', $request))->assertForbidden();
        $this->actingAs($reviewer)->post(route('member.committee-requests.claim', $request))->assertRedirect();
        $this->assertSame(CommitteeRequest::STAGE_REVIEW, $request->refresh()->workflow_stage);
        $this->actingAs($reviewer)->post(route('member.committee-requests.review.complete', $request), [
            'approval_assignee_id' => $approver->id, 'review_note' => 'Fixture review.', 'recommendation' => 'approve',
        ])->assertRedirect();
        $this->assertSame(CommitteeRequest::STAGE_APPROVAL, $request->refresh()->workflow_stage);
        $this->actingAs($ordinary)->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($reviewer)->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($approver)->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])->assertRedirect();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
        $activityCount = $request->activities()->count();
        $this->assertGreaterThan(1, $activityCount);
        $this->import([...$payload, 'details' => 'Do not overwrite a processed request.'], time() + 1)
            ->assertOk()->assertJsonPath('duplicate', true)->assertJsonPath('status', 'approved');
        $this->assertSame('Simulated CBRRS financial request.', $request->refresh()->payload['description']);
        $this->assertSame($activityCount, $request->activities()->count());
        Mail::assertQueued(CommitteeRequestDecisionMail::class, 1);
        Mail::assertQueued(CommitteeRequestDecisionMail::class, fn (CommitteeRequestDecisionMail $mail): bool => $mail->hasTo('fixture.requester@example.test') && $mail->status === 'approved');
    }

    public function test_import_is_visible_to_authorized_admin_and_counted_separately_in_analytics(): void
    {
        $this->import($this->payload())->assertOk();
        CommitteeRequest::factory()->create(['committee_key' => 'cfim', 'source' => CommitteeRequest::SOURCE_INTERNAL]);
        $this->actingAs($this->adviser())->get(route('admin.committee-requests'))
            ->assertOk()->assertSee('Imported submission')->assertSee('Fixture Requester');
        $metrics = DashboardMetrics::analytics(now()->subDay(), now()->endOfDay(), 'cfim');
        $this->assertSame(1, (int) $metrics['requestSourceDistribution'][CommitteeRequest::SOURCE_IMPORTED]);
        $this->assertSame(1, (int) $metrics['requestSourceDistribution'][CommitteeRequest::SOURCE_INTERNAL]);
    }

    public function test_outside_committee_cannot_see_import_or_download_its_private_attachment(): void
    {
        $this->import([...$this->payload(), 'attachments' => [
            ['drive_file_id' => 'private-fixture', 'name' => 'budget.txt', 'content_base64' => base64_encode('Private fixture budget')],
        ]])->assertOk();
        $request = CommitteeRequest::sole();
        $outsider = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'chear']);
        UserCommitteeAssignment::create(['user_id' => $outsider->id, 'committee_key' => 'chear', 'position' => 'Member', 'active' => true]);
        $this->actingAs($outsider)->get(route('member.committee-requests'))->assertOk()->assertDontSee('Fixture Requester');
        $this->get(route('member.committee-requests.attachment', $request))->assertNotFound();
    }

    public function test_imported_request_card_shows_requester_identity_and_details(): void
    {
        $this->import($this->payload())->assertOk();

        $viewer = $this->workflowMember('cfim-viewer@example.test', 'Member');

        $this->actingAs($viewer)
            ->withHeader('X-UIM-Fragment', 'committee-request-results')
            ->get(route('member.committee-requests'))
            ->assertOk()
            ->assertSee('data-committee-request-results', false)
            ->assertSee('Fixture Requester')
            ->assertSee('fixture.<wbr>requester@<wbr>example.<wbr>test', false)
            ->assertSee('Imported submission')
            ->assertSee('Request details')
            ->assertSee('Simulated CBRRS financial request.')
            ->assertSee('Google Forms import')
            ->assertDontSee('Former member');
    }

    public function test_attachments_store_privately_and_blocked_files_are_skipped(): void
    {
        config(['guest_forms.attachment_max_bytes' => 200]);
        $this->import([...$this->payload(), 'attachments' => [
            ['drive_file_id' => 'fixture-1', 'name' => 'budget.txt', 'content_base64' => base64_encode('A valid budget attachment')],
            ['drive_file_id' => 'fixture-2', 'name' => 'script.php', 'content_base64' => base64_encode('<?php evil();')],
            ['drive_file_id' => 'fixture-3', 'name' => 'huge.txt', 'content_base64' => base64_encode(str_repeat('x', 201))],
        ]])->assertOk();

        $attachments = CommitteeRequest::sole()->payload['attachments'];
        $this->assertCount(1, $attachments);
        Storage::disk('documents')->assertExists($attachments[0]['path']);
        $this->assertSame('budget.txt', $attachments[0]['name']);
        $this->assertSame($attachments[0], CommitteeRequest::sole()->payload['attachment']);
        $references = CommitteeRequest::sole()->payload['import_attachment_references'];
        $this->assertCount(3, $references);
        $this->assertSame(['available', 'unavailable', 'unavailable'], array_column($references, 'status'));
        $this->assertSame('fixture-2', $references[1]['drive_file_id']);
        $this->assertStringNotContainsString('content_base64', json_encode(CommitteeRequest::sole()->payload));

        $viewer = $this->workflowMember('attachment-viewer@example.test', 'Member');
        $this->actingAs($viewer)->get(route('member.committee-requests'))->assertOk()
            ->assertSee('Some supporting files could not be imported.');
    }
}
