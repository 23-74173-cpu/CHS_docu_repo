<?php

namespace Tests\Feature;

use App\Models\CouncilRosterEntry;
use App\Models\GuestImportReceipt;
use App\Models\GuestRequest;
use App\Models\User;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['guest_forms.accept_new_intake' => true]);
        Storage::fake('documents');
        config(['guest_forms.forms.cfim' => ['id' => 'simulated-cfim', 'secret' => str_repeat('f', 32), 'verified_email' => true]]);
        config(['guest_forms.forms.cads' => ['id' => 'simulated-cads', 'secret' => str_repeat('c', 32), 'verified_email' => false, 'source' => 'Google Forms / CADS Document Tracking']]);
    }

    private function payload(): array
    {
        return ['google_response_id' => 'simulated-response', 'requester_name' => 'Fixture Member',
            'requester_email' => 'fixture@example.test', 'email_verified' => true,
            'request_type' => 'document', 'details' => 'Simulated request.', 'submitted_at' => now()->subMinute()->toIso8601String()];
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

    public function test_simulated_signed_import_is_idempotent_and_committee_is_trusted(): void
    {
        $payload = $this->payload();
        $first = $this->import($payload)->assertOk()->assertJsonPath('duplicate', false);
        $this->import($payload, time() + 1)->assertOk()->assertJsonPath('status', 'pending_review')
            ->assertJsonPath('duplicate', true)->assertJsonPath('reference', $first->json('reference'));
        $this->assertDatabaseCount('guest_requests', 1);
        $this->assertDatabaseCount('guest_import_receipts', 1);
        $this->assertDatabaseHas('guest_requests', ['committee_key' => 'cfim', 'source' => 'Google Forms / Guest', 'eligibility_status' => 'unverified']);
        $this->assertDatabaseCount('guest_request_activities', 1);
    }

    public function test_forged_stale_wrong_form_or_missing_secret_fail_closed(): void
    {
        $this->import($this->payload(), secret: 'wrong')->assertUnauthorized();
        $this->import($this->payload(), time() - 301)->assertUnauthorized();
        $this->import($this->payload(), time() + 301)->assertUnauthorized();
        $this->import($this->payload(), form: 'unknown')->assertUnauthorized();
        config(['guest_forms.forms.cfim.secret' => null]);
        $this->import($this->payload())->assertUnauthorized();
        $this->assertDatabaseCount('guest_requests', 0);
    }

    public function test_payload_committee_spoof_and_invalid_details_are_rejected(): void
    {
        $this->import([...$this->payload(), 'committee_key' => 'cads'])->assertUnprocessable();
        $this->import([...$this->payload(), 'committee' => 'chear'])->assertUnprocessable();
        $this->import([...$this->payload(), 'requester_email' => 'not-email'])->assertUnprocessable();
        $this->assertDatabaseCount('guest_requests', 0);
    }

    public function test_shared_form_secrets_are_rejected_to_prevent_cross_committee_replay(): void
    {
        config(['guest_forms.forms.chear' => ['id' => 'other-form', 'secret' => str_repeat('f', 32)]]);
        $this->import($this->payload())->assertUnauthorized();
        $this->import($this->payload(), form: 'other-form')->assertUnauthorized();
        $this->assertDatabaseCount('guest_requests', 0);
    }

    public function test_missing_email_is_rejected_without_creating_receipts_or_requests(): void
    {
        $this->import([...$this->payload(), 'requester_email' => ''])->assertUnprocessable()
            ->assertJsonValidationErrors('requester_email');
        $this->assertDatabaseCount('guest_requests', 0);
        $this->assertDatabaseCount('guest_import_receipts', 0);
    }

    public function test_verified_roster_match_is_required_not_just_email_claim(): void
    {
        $roster = CouncilRosterEntry::factory()->create(['email' => 'fixture@example.test', 'committee_key' => 'cfim']);
        $this->import($this->payload())->assertOk();
        $this->assertDatabaseHas('guest_requests', ['roster_entry_id' => $roster->id, 'eligibility_status' => 'verified']);
        config(['guest_forms.forms.cfim.verified_email' => false]);
        $this->import([...$this->payload(), 'google_response_id' => 'untrusted-email'])->assertOk();
        $this->assertDatabaseHas('guest_requests', ['google_response_id' => 'untrusted-email', 'email_verified' => false, 'eligibility_status' => 'unverified']);
    }

    public function test_private_attachment_and_unavailable_files_do_not_drop_request(): void
    {
        config(['guest_forms.attachment_max_bytes' => 200]);
        $this->import([...$this->payload(), 'attachments' => [
            ['drive_file_id' => 'fixture-1', 'name' => 'note.txt', 'content_base64' => base64_encode('A valid text attachment')],
            ['drive_file_id' => 'fixture-2', 'name' => 'script.php', 'content_base64' => base64_encode('<?php evil();')],
            ['drive_file_id' => 'fixture-3', 'name' => 'huge.txt', 'content_base64' => base64_encode(str_repeat('x', 201))],
        ]])->assertOk();
        $attachments = GuestRequest::firstOrFail()->attachments;
        Storage::disk('documents')->assertExists($attachments[0]->stored_path);
        $this->assertSame('available', $attachments[0]->status);
        $this->assertSame('unavailable', $attachments[1]->status);
        $this->assertSame('unavailable', $attachments[2]->status);
        $this->assertStringNotContainsString('content_base64', json_encode(GuestRequest::first()->raw_payload));
    }

    public function test_missing_attachment_imports_and_large_body_is_rejected(): void
    {
        $this->import([...$this->payload(), 'attachments' => [['drive_file_id' => 'unavailable-file', 'name' => 'missing.pdf', 'unavailable' => true]]])->assertOk();
        $this->assertDatabaseHas('guest_request_attachments', ['drive_file_id' => 'unavailable-file', 'status' => 'unavailable']);
        config(['guest_forms.max_body_bytes' => 100]);
        $this->import($this->payload())->assertStatus(413);
    }

    public function test_persistent_receipt_rejects_reuse_without_matching_request(): void
    {
        $data = $this->payload();
        $time = time();
        $signature = hash_hmac('sha256', $time.'.'.json_encode($data), str_repeat('f', 32));
        GuestImportReceipt::factory()->create(['signature_hash' => hash('sha256', 'simulated-cfim.'.$signature)]);
        $this->import($data, $time)->assertStatus(409);
    }

    public function test_import_endpoint_is_throttled(): void
    {
        for ($i = 0; $i < 31; $i++) {
            $response = $this->import($this->payload());
        }
        $response->assertStatus(429);
    }

    public function test_notification_failure_does_not_delete_a_committed_private_attachment(): void
    {
        User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $this->mock(Dispatcher::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('Fixture queue outage'));
        });
        $payload = [...$this->payload(), 'attachments' => [
            ['drive_file_id' => 'fixture-file', 'name' => 'note.txt', 'content_base64' => base64_encode('Fixture private attachment')],
        ]];
        $this->import($payload)->assertStatus(500);
        $guest = GuestRequest::sole();
        Storage::disk('documents')->assertExists($guest->attachments()->sole()->stored_path);
        $this->assertDatabaseCount('guest_import_receipts', 1);
        $this->import($payload, time() + 1)->assertOk()->assertJsonPath('duplicate', true);
        Storage::disk('documents')->assertExists($guest->attachments()->sole()->stored_path);
        $this->assertDatabaseCount('guest_requests', 1);
    }

    public function test_cads_import_preserves_structured_answers_and_canonical_fields(): void
    {
        $payload = [
            'google_response_id' => 'cads-response-1',
            'requester_name' => 'CADS Officer',
            'requester_email' => 'cads@example.test',
            'email_verified' => false,
            'request_type' => 'document_tracking',
            'details' => 'Document project title',
            'submitted_at' => '2026-10-16T09:30:00+08:00',
            'cads' => [
                'position_category' => 'Committee Head',
                'specified_position' => 'CADS Head',
                'document_types' => ['Endorsement Letter', 'Resolution'],
                'document_url' => 'https://docs.google.com/document/d/cads-document/edit',
                'project_title' => 'Academic documents',
                'finalization_status' => 'Completed',
                'requester_remarks' => 'Please review the final copy.',
            ],
            'answers' => [
                'Data Privacy Consent' => ['I consent'],
                'Document Type' => ['Endorsement Letter', 'Resolution'],
                'Remarks (For Secretariat Use Only)' => ['Please review the final copy.'],
            ],
        ];

        $response = $this->import($payload, form: 'simulated-cads', secret: str_repeat('c', 32));

        $response->assertOk()->assertJsonPath('duplicate', false)->assertJsonPath('status', 'pending_review');
        $request = GuestRequest::sole();
        $this->assertSame('UIM-', substr($request->reference, 0, 4));
        $this->assertSame('Google Forms / CADS Document Tracking', $request->source);
        $this->assertSame('2026-10-16 01:30:00', $request->submitted_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('Resolution', $request->raw_payload['cads']['document_types'][1]);
        $this->assertSame(['Endorsement Letter', 'Resolution'], $request->raw_payload['answers']['Document Type']);
    }

    public function test_cads_document_url_must_be_a_safe_http_or_https_url(): void
    {
        $payload = [
            'google_response_id' => 'cads-response-unsafe-url',
            'requester_name' => 'CADS Officer',
            'requester_email' => 'cads@example.test',
            'email_verified' => false,
            'request_type' => 'document_tracking',
            'details' => 'Document project title',
            'submitted_at' => now()->subMinute()->toIso8601String(),
            'cads' => ['document_url' => 'javascript:alert(1)'],
        ];

        $this->import($payload, form: 'simulated-cads', secret: str_repeat('c', 32))
            ->assertUnprocessable()->assertJsonValidationErrors('cads.document_url');
        $this->assertDatabaseCount('guest_requests', 0);
    }

    public function test_new_anonymous_intake_is_closed_by_default_before_any_write(): void
    {
        config(['guest_forms.accept_new_intake' => false]);

        $this->import($this->payload())->assertStatus(410);
        $this->assertDatabaseCount('guest_requests', 0);
        $this->assertDatabaseCount('guest_import_receipts', 0);
        $this->assertDatabaseCount('committee_requests', 0);
    }
}
