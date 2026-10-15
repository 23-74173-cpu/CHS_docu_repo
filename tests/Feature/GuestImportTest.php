<?php

namespace Tests\Feature;

use App\Models\CouncilRosterEntry;
use App\Models\GuestImportReceipt;
use App\Models\GuestRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        config(['guest_forms.forms.cfim' => ['id' => 'simulated-cfim', 'secret' => str_repeat('f', 32), 'verified_email' => true]]);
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
        $this->import($this->payload())->assertOk();
        $this->import($this->payload())->assertOk()->assertJsonPath('status', 'pending_review');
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
}
