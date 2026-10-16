<?php

namespace Tests\Feature;

use App\Mail\CommitteeRequestDecisionMail;
use App\Models\CommitteeImportReceipt;
use App\Models\CommitteeRequest;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommitteeImportTest extends TestCase
{
    use RefreshDatabase;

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
        $this->actingAs($this->adviser())
            ->put(route('admin.committee-workflow-authorities.update'), [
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

        $this->actingAs($this->adviser())->post(route('admin.committee-requests.override', $request), [
            'status' => CommitteeRequest::STATUS_APPROVED,
            'reason' => 'Emergency approval issued during the break period.',
            'confirmed' => true,
        ])->assertRedirect();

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
        $response = $this->import($this->payload())->assertOk()->assertJsonPath('status', 'pending');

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

        $this->import($this->payload())->assertOk()->assertJsonPath('status', 'pending');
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
        config(['guest_forms.forms.chear' => ['id' => 'simulated-chear', 'secret' => str_repeat('f', 32), 'verified_email' => false]]);
        $this->import($this->payload(), form: 'simulated-chear')->assertOk();
        $this->assertSame(0, CommitteeRequest::count());
        $this->assertDatabaseHas('guest_requests', ['committee_key' => 'chear', 'google_response_id' => 'simulated-response', 'status' => 'pending_review']);
        $this->assertStringStartsWith('UIM-', GuestRequest::sole()->reference);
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
        $this->assertStringNotContainsString('content_base64', json_encode(CommitteeRequest::sole()->payload));
    }
}
