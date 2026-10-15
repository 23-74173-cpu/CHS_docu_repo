<?php

namespace Tests\Feature;

use App\Models\CouncilRosterEntry;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestImportReceipt;
use App\Models\GuestRequest;
use App\Models\GuestRequestActivity;
use App\Models\GuestRequestAttachment;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuestRequestSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_persist_the_graph_with_usable_relationships_and_casts(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $roster = CouncilRosterEntry::factory()->create();
        $request = GuestRequest::factory()->for($roster, 'rosterEntry')->create([
            'reviewer_id' => $user->id,
            'approval_assignee_id' => $user->id,
            'email_confirmed_by' => $user->id,
            'email_confirmed_at' => now(),
            'review_claimed_at' => now(),
            'reviewed_at' => now(),
            'decided_by' => $user->id,
            'decided_at' => now(),
        ])->refresh();
        $activity = GuestRequestActivity::factory()->for($request, 'request')->for($user, 'actor')->create();
        $attachment = GuestRequestAttachment::factory()->for($request, 'request')->create(['size' => 42]);
        $receipt = GuestImportReceipt::factory()->for($request, 'request')->create();
        $grant = GuestDeliveryGrant::factory()->for($request, 'request')->for($user, 'creator')->create()->refresh();
        $attempt = GuestDeliveryAttempt::factory()->for($grant, 'grant')->create([
            'started_at' => now(), 'sent_at' => now(), 'failed_at' => now(),
        ])->refresh();

        $this->assertTrue($request->rosterEntry->is($roster));
        $this->assertTrue($roster->refresh()->active);
        $this->assertTrue($request->reviewer->is($user));
        $this->assertTrue($request->approvalAssignee->is($user));
        $this->assertTrue($request->confirmer->is($user));
        $this->assertTrue($request->activities->sole()->is($activity));
        $this->assertTrue($request->attachments->sole()->is($attachment));
        $this->assertTrue($request->deliveryGrants->sole()->is($grant));
        $this->assertTrue($request->deliveryAttempts->sole()->is($attempt));
        $this->assertTrue($activity->request->is($request));
        $this->assertTrue($activity->actor->is($user));
        $this->assertTrue($attachment->request->is($request));
        $this->assertTrue($receipt->request->is($request));
        $this->assertTrue($grant->request->is($request));
        $this->assertTrue($grant->creator->is($user));
        $this->assertSame($grant->document_id, $grant->document->id);
        $this->assertTrue($attempt->request->is($request));
        $this->assertTrue($attempt->grant->is($grant));
        $this->assertSame(['test_fixture' => true], $activity->refresh()->meta);
        $this->assertSame(42, $attachment->refresh()->size);
        $this->assertSame('unavailable', $attachment->status);
        $this->assertSame(now()->timestamp, $receipt->refresh()->signed_at);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $receipt->signature_hash);
        $this->assertTrue(Str::isUuid($grant->id));
        $this->assertFalse($grant->getIncrementing());
        $this->assertSame('string', $grant->getKeyType());
        $this->assertSame(3, $grant->download_limit);
        $this->assertSame(0, $grant->download_count);
        $this->assertInstanceOf(Carbon::class, $grant->expires_at);
        $this->assertNull($grant->revoked_at);
        $this->assertSame('queued', $attempt->status);
        foreach (['queued_at', 'started_at', 'sent_at', 'failed_at'] as $field) {
            $this->assertInstanceOf(Carbon::class, $attempt->{$field});
        }
        foreach (['submitted_at', 'email_confirmed_at', 'review_claimed_at', 'reviewed_at', 'decided_at'] as $field) {
            $this->assertInstanceOf(Carbon::class, $request->{$field});
        }
        $this->assertFalse($request->email_verified);
        $this->assertSame(['test_fixture' => true], $request->raw_payload);
        $this->assertSame('Google Forms / Guest', $request->source);
        $this->assertSame('unverified', $request->eligibility_status);
        $this->assertSame(GuestRequest::PENDING_REVIEW, $request->status);
    }

    public function test_references_are_generated_uniquely_and_explicit_references_are_preserved(): void
    {
        $requests = GuestRequest::factory()->count(2)->create();

        foreach ($requests as $request) {
            $this->assertMatchesRegularExpression('/^UIM-[0-9A-HJKMNP-TV-Z]{26}$/', $request->reference);
        }
        $this->assertNotSame($requests[0]->reference, $requests[1]->reference);
        $this->assertSame('UIM-fixture', GuestRequest::factory()->create(['reference' => 'UIM-fixture'])->reference);
    }

    public function test_duplicate_form_response_pairs_are_rejected_by_the_database(): void
    {
        GuestRequest::factory()->create(['form_id' => 'fake-form', 'google_response_id' => 'fake-response']);
        GuestRequest::factory()->create(['form_id' => 'another-fake-form', 'google_response_id' => 'fake-response']);
        GuestRequest::factory()->create(['form_id' => 'fake-form', 'google_response_id' => 'another-fake-response']);

        $this->expectException(UniqueConstraintViolationException::class);

        GuestRequest::factory()->create(['form_id' => 'fake-form', 'google_response_id' => 'fake-response']);
    }

    public function test_duplicate_references_are_rejected_by_the_database(): void
    {
        $request = GuestRequest::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        GuestRequest::factory()->create(['reference' => $request->reference]);
    }

    public function test_roster_email_is_unique_within_a_committee(): void
    {
        CouncilRosterEntry::factory()->create(['email' => 'fixture@example.test', 'committee_key' => 'cfim']);
        CouncilRosterEntry::factory()->create(['email' => 'fixture@example.test', 'committee_key' => 'chear']);

        $this->expectException(UniqueConstraintViolationException::class);

        CouncilRosterEntry::factory()->create(['email' => 'fixture@example.test', 'committee_key' => 'cfim']);
    }

    public function test_import_receipt_hashes_cannot_be_replayed(): void
    {
        $receipt = GuestImportReceipt::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        GuestImportReceipt::factory()->create(['signature_hash' => $receipt->signature_hash]);
    }

    #[DataProvider('visibilityRoles')]
    public function test_visibility_fails_closed_outside_member_committees_or_admin_bypass(string $role, ?string $adminRole, ?string $committee, int $count): void
    {
        $user = User::factory()->create(['role' => $role, 'admin_role' => $adminRole, 'committee_key' => $committee]);
        $own = GuestRequest::factory()->create(['committee_key' => 'cfim', 'reviewer_id' => $user->id]);
        GuestRequest::factory()->create(['committee_key' => 'chear', 'approval_assignee_id' => $user->id]);

        $visible = GuestRequest::visibleTo($user)->get();

        $this->assertCount($count, $visible);
        if ($count === 1) {
            $this->assertTrue($visible->sole()->is($own));
        }
    }

    public static function visibilityRoles(): array
    {
        return [
            'member' => [User::ROLE_MEMBER, null, 'cfim', 1],
            'unassigned' => [User::ROLE_MEMBER, null, null, 0],
            'unknown committee' => [User::ROLE_MEMBER, null, 'unknown', 0],
            'executive even when assigned' => [User::ROLE_ADMIN, User::ADMIN_ROLE_EXECUTIVE, 'cfim', 0],
            'adviser' => [User::ROLE_ADMIN, User::ADMIN_ROLE_ADVISER, null, 2],
            'legacy admin' => [User::ROLE_ADMIN, null, null, 2],
            'other admin' => [User::ROLE_ADMIN, 'unknown', 'cfim', 0],
            'other role' => ['guest', null, 'cfim', 0],
        ];
    }

    public function test_inactive_assignments_do_not_fall_back_to_legacy_committee_visibility(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => 'cfim', 'position' => 'Member', 'active' => false]);
        GuestRequest::factory()->create(['committee_key' => 'cfim']);

        $this->assertFalse(GuestRequest::visibleTo($user)->exists());
    }

    public function test_delivery_requires_a_verified_current_active_roster_email_and_committee_match(): void
    {
        $roster = CouncilRosterEntry::factory()->create(['email' => ' Fixture@Example.Test ', 'committee_key' => 'cfim']);
        $request = GuestRequest::factory()->for($roster, 'rosterEntry')->create([
            'requester_email' => ' fixture@EXAMPLE.test ', 'committee_key' => 'cfim', 'email_verified' => true,
        ]);

        $this->assertTrue($request->deliveryEligible());
        $request->load('rosterEntry');
        $roster->update(['active' => false]);
        $this->assertFalse($request->deliveryEligible());
        $roster->update(['active' => true, 'email' => 'changed@example.test']);
        $this->assertFalse($request->deliveryEligible());
        $roster->update(['email' => 'fixture@example.test', 'committee_key' => 'chear']);
        $this->assertFalse($request->deliveryEligible());
        $roster->update(['committee_key' => 'cfim']);
        $request->requester_email = 'changed-requester@example.test';
        $this->assertFalse($request->deliveryEligible());
        $request->requester_email = 'fixture@example.test';
        $request->email_verified = false;
        $this->assertFalse($request->deliveryEligible());
        $request->email_verified = true;
        $request->roster_entry_id = null;
        $this->assertFalse($request->deliveryEligible());
    }

    public function test_delivery_confirmation_requires_both_confirmer_and_timestamp_without_a_roster(): void
    {
        $request = GuestRequest::factory()->create();
        $this->assertFalse($request->deliveryEligible());

        $request->email_confirmed_by = User::factory()->create()->id;
        $this->assertFalse($request->deliveryEligible());
        $request->email_confirmed_at = now();
        $request->save();
        $this->assertTrue($request->refresh()->deliveryEligible());
        $request->email_confirmed_by = null;
        $this->assertFalse($request->deliveryEligible());
    }

    public function test_deleting_a_request_cascades_its_guest_records_without_deleting_the_document(): void
    {
        $attempt = GuestDeliveryAttempt::factory()->create();
        $request = $attempt->request;
        $document = $attempt->grant->document;
        GuestRequestActivity::factory()->for($request, 'request')->create();
        GuestRequestAttachment::factory()->for($request, 'request')->create();
        GuestImportReceipt::factory()->for($request, 'request')->create();

        $request->delete();

        foreach (['guest_requests', 'guest_request_activities', 'guest_request_attachments', 'guest_import_receipts', 'guest_delivery_grants', 'guest_delivery_attempts'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }

    public function test_deleting_roster_and_user_records_nulls_optional_links_and_revokes_eligibility(): void
    {
        $user = User::factory()->create();
        $roster = CouncilRosterEntry::factory()->create();
        $request = GuestRequest::factory()->for($roster, 'rosterEntry')->create([
            'email_confirmed_by' => $user->id,
            'email_confirmed_at' => now(),
            'reviewer_id' => $user->id,
            'approval_assignee_id' => $user->id,
            'decided_by' => $user->id,
        ]);
        $activity = GuestRequestActivity::factory()->for($request, 'request')->for($user, 'actor')->create();
        $grant = GuestDeliveryGrant::factory()->for($request, 'request')->for($user, 'creator')->create();

        $roster->delete();
        $user->delete();
        $request->refresh();

        foreach (['roster_entry_id', 'email_confirmed_by', 'reviewer_id', 'approval_assignee_id', 'decided_by'] as $field) {
            $this->assertNull($request->{$field});
        }
        $this->assertNull($activity->refresh()->actor_id);
        $this->assertNull($grant->refresh()->created_by);
        $this->assertFalse($request->deliveryEligible());
    }

    public function test_delivery_grants_prevent_hard_deletion_of_their_documents(): void
    {
        $grant = GuestDeliveryGrant::factory()->create();

        try {
            $grant->document->forceDelete();
            $this->fail('A delivery grant must retain its document.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
        }

        $this->assertDatabaseHas('documents', ['id' => $grant->document_id]);
        $this->assertDatabaseHas('guest_delivery_grants', ['id' => $grant->id]);
    }
}
