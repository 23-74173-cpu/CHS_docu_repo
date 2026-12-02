<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Services\CommitteeRequests;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class CommitteeRequestManagementTest extends TestCase
{
    use ProtectedActionFixtures;

    private function draft(User $creator, array $overrides = []): CommitteeRequest
    {
        $draft = CommitteeRequest::factory()->create(array_replace([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'source' => CommitteeRequest::SOURCE_INTERNAL,
            'created_by' => $creator->id,
            'requester_name' => 'Original requester',
            'requester_email' => 'original@example.test',
            'subject' => 'Fund request',
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_DRAFT,
            'payload' => [
                'org' => 'Original organization',
                'request_type' => 'Fund request',
                'amount' => '125.00',
                'description' => 'Original purpose',
                'privacy_consent' => ['accepted' => true, 'recorded_at' => '2026-11-20T10:00:00Z'],
                'attachment' => ['path' => 'committee-requests/private/original.pdf', 'name' => 'original.pdf'],
            ],
        ], $overrides));

        $draft->activities()->create([
            'user_id' => $creator->id,
            'action' => CommitteeRequestActivity::ACTION_DRAFT_CREATED,
            'meta' => ['workflow_stage' => CommitteeRequest::STAGE_DRAFT],
        ]);

        return $draft;
    }

    /** @return array<string, mixed> */
    private function validDraftInput(CommitteeRequest $draft, array $overrides = []): array
    {
        return array_replace([
            'draft_revision' => CommitteeRequests::draftRevision($draft),
            'kind' => $draft->kind,
            'org' => $draft->payload['org'],
            'request_type' => $draft->payload['request_type'],
            'amount' => $draft->payload['amount'],
            'description' => $draft->payload['description'],
        ], $overrides);
    }

    private function member(string $committee = 'cfim'): User
    {
        return User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
        ]);
    }

    public function test_member_can_edit_own_draft_and_preserves_protected_request_data(): void
    {
        $owner = $this->member();
        $draft = $this->draft($owner);

        $this->actingAs($owner)
            ->put(route('member.committee-requests.draft.update', $draft), $this->validDraftInput($draft->fresh(), [
                'org' => 'Updated organization',
                'request_type' => 'Supporting documents',
                'description' => 'Updated purpose',
            ]))
            ->assertRedirect(route('member.committee-requests.show', $draft));

        $draft->refresh();
        $this->assertSame('Supporting documents', $draft->subject);
        $this->assertSame('Updated organization', $draft->payload['org']);
        $this->assertSame('Updated purpose', $draft->payload['description']);
        $this->assertSame(['accepted' => true, 'recorded_at' => '2026-11-20T10:00:00Z'], $draft->payload['privacy_consent']);
        $this->assertSame('committee-requests/private/original.pdf', $draft->payload['attachment']['path']);
        $this->assertSame('Original requester', $draft->requester_name);
        $this->assertSame('original@example.test', $draft->requester_email);
        $this->assertSame(CommitteeRequest::STATUS_PENDING, $draft->status);
        $this->assertSame(CommitteeRequest::STAGE_DRAFT, $draft->workflow_stage);
        $this->assertSame(1, $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->count());
    }

    public function test_member_and_admin_draft_routes_render_the_shared_editor_in_their_own_portals(): void
    {
        $member = $this->member();
        $memberDraft = $this->draft($member);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        $adminDraft = $this->draft($admin);

        $this->actingAs($member)->get(route('member.committee-requests.edit', $memberDraft))
            ->assertOk()->assertViewIs('committee-requests.edit')->assertViewHas('prefix', 'member')
            ->assertSee('Member navigation sections')
            ->assertSee(route('member.committee-requests.draft.update', $memberDraft), false);
        $this->actingAs($admin)->get(route('admin.committee-requests.edit', $adminDraft))
            ->assertOk()->assertViewIs('committee-requests.edit')->assertViewHas('prefix', 'admin')
            ->assertSee('Admin navigation sections')->assertSee('Admin')
            ->assertSee(route('admin.committee-requests.draft.update', $adminDraft), false);

        $this->put(route('admin.committee-requests.draft.update', $adminDraft), $this->validDraftInput($adminDraft->fresh(), [
            'description' => 'Admin-owned draft updated',
        ]))->assertRedirect(route('admin.committee-requests.show', $adminDraft));
        $this->assertSame('Admin-owned draft updated', $adminDraft->fresh()->payload['description']);
    }

    public function test_non_owner_member_and_non_creator_admin_cannot_edit_a_draft(): void
    {
        $owner = $this->member();
        $draft = $this->draft($owner);
        $otherMember = $this->member();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);

        $this->actingAs($otherMember)->get(route('member.committee-requests.edit', $draft))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.committee-requests.edit', $draft))->assertForbidden();
        $this->assertSame('Fund request', $draft->fresh()->subject);
        $this->assertSame(0, $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->count());
    }

    public function test_non_editable_workflow_states_cannot_be_opened_or_updated(): void
    {
        $owner = $this->member();
        $states = [
            [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STAGE_SUBMITTED, null],
            [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STAGE_COMMITTEE_REVIEW, null],
            [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STAGE_REVIEW, null],
            [CommitteeRequest::STATUS_PENDING, CommitteeRequest::STAGE_APPROVAL, null],
            [CommitteeRequest::STATUS_APPROVED, CommitteeRequest::STAGE_APPROVAL, null],
            [CommitteeRequest::STATUS_DECLINED, CommitteeRequest::STAGE_REVIEW, null],
            [CommitteeRequest::STATUS_CANCELLED, null, null],
            [CommitteeRequest::STATUS_APPROVED, null, now()],
        ];

        foreach ($states as [$status, $stage, $completedAt]) {
            $draft = $this->draft($owner, [
                'status' => $status,
                'workflow_stage' => $stage,
                'completed_at' => $completedAt,
            ]);
            $input = $this->validDraftInput($draft, ['description' => 'Must not be applied']);

            $this->actingAs($owner)->get(route('member.committee-requests.edit', $draft))->assertForbidden();
            $this->put(route('member.committee-requests.draft.update', $draft), $input)->assertForbidden();
            $this->assertSame('Original purpose', $draft->fresh()->payload['description']);
            $this->assertSame(0, $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->count());
        }
    }

    public function test_invalid_and_prohibited_draft_fields_return_validation_errors_without_writes(): void
    {
        $owner = $this->member();
        $draft = $this->draft($owner);
        $invalid = $this->validDraftInput($draft, ['description' => '']);

        $this->actingAs($owner)->put(route('member.committee-requests.draft.update', $draft), $invalid)
            ->assertSessionHasErrors('description');
        $this->put(route('member.committee-requests.draft.update', $draft), $this->validDraftInput($draft, [
            'amount' => '1000000000',
        ]))->assertSessionHasErrors('amount');
        $prohibited = $this->validDraftInput($draft, ['committee_key' => 'cads']);
        $this->put(route('member.committee-requests.draft.update', $draft), $prohibited)
            ->assertSessionHasErrors('committee_key');

        $this->assertSame('Original purpose', $draft->fresh()->payload['description']);
        $this->assertSame('cfim', $draft->fresh()->committee_key);
        $this->assertSame(0, $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->count());
    }

    public function test_stale_competing_save_is_rejected_and_does_not_overwrite_the_winning_revision(): void
    {
        $owner = $this->member();
        $draft = $this->draft($owner);
        $staleInput = $this->validDraftInput($draft->fresh(), ['description' => 'Stale competing value']);
        $winningInput = $this->validDraftInput($draft->fresh(), ['description' => 'Winning revision']);

        $this->actingAs($owner)->put(route('member.committee-requests.draft.update', $draft), $winningInput)
            ->assertRedirect(route('member.committee-requests.show', $draft));
        $this->put(route('member.committee-requests.draft.update', $draft), $staleInput)
            ->assertRedirect(route('member.committee-requests.edit', $draft))
            ->assertSessionHasErrors('draft_revision');

        $this->assertSame('Winning revision', $draft->fresh()->payload['description']);
        $this->assertSame(1, $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->count());
    }

    public function test_changed_draft_logs_one_activity_and_no_op_save_logs_none(): void
    {
        $owner = $this->member();
        $draft = $this->draft($owner);
        $changed = $this->validDraftInput($draft->fresh(), ['description' => 'Changed purpose']);

        $this->actingAs($owner)->put(route('member.committee-requests.draft.update', $draft), $changed)->assertRedirect();
        $activity = $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->sole();
        $this->assertSame(['description'], $activity->meta['changed_fields']);
        $this->assertSame($owner->id, $activity->user_id);

        $updated = $draft->fresh();
        $this->put(route('member.committee-requests.draft.update', $updated), $this->validDraftInput($updated))
            ->assertRedirect(route('member.committee-requests.show', $updated));
        $this->assertSame(1, $draft->activities()->where('action', CommitteeRequestActivity::ACTION_DRAFT_UPDATED)->count());
    }

    public function test_owner_can_withdraw_pending_drafts_at_each_stage_and_record_is_retained(): void
    {
        $owner = $this->member();
        foreach ([
            CommitteeRequest::STAGE_DRAFT,
            CommitteeRequest::STAGE_SUBMITTED,
            CommitteeRequest::STAGE_COMMITTEE_REVIEW,
            CommitteeRequest::STAGE_REVIEW,
            CommitteeRequest::STAGE_APPROVAL,
        ] as $stage) {
            $request = $this->draft($owner, ['workflow_stage' => $stage]);

            $this->actingAs($owner)->post(route('member.committee-requests.decide', $request), [
                'status' => CommitteeRequest::STATUS_CANCELLED,
            ])->assertRedirect();

            $this->assertModelExists($request->fresh());
            $this->assertSame(CommitteeRequest::STATUS_CANCELLED, $request->fresh()->status);
            $this->assertNull($request->fresh()->workflow_stage);
            $this->assertSame(1, $request->activities()->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)->count());
        }
    }

    public function test_withdrawal_enforces_ownership_and_terminal_states_but_allows_adviser_override(): void
    {
        $owner = $this->member();
        $request = $this->draft($owner);
        $other = $this->member();

        $this->actingAs($other)->post(route('member.committee-requests.decide', $request), [
            'status' => CommitteeRequest::STATUS_CANCELLED,
        ])->assertForbidden();
        $this->assertSame(CommitteeRequest::STATUS_PENDING, $request->fresh()->status);

        $request->update(['status' => CommitteeRequest::STATUS_APPROVED, 'completed_at' => now()]);
        $this->actingAs($owner)->post(route('member.committee-requests.decide', $request), [
            'status' => CommitteeRequest::STATUS_CANCELLED,
        ])->assertForbidden();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->fresh()->status);
        $this->assertSame(0, $request->activities()->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)->count());

        foreach ([CommitteeRequest::STATUS_DECLINED, CommitteeRequest::STATUS_CANCELLED] as $terminalStatus) {
            $terminal = $this->draft($owner, [
                'status' => $terminalStatus,
                'workflow_stage' => null,
            ]);
            $this->actingAs($owner)->post(route('member.committee-requests.decide', $terminal), [
                'status' => CommitteeRequest::STATUS_CANCELLED,
            ])->assertForbidden();
            $this->assertSame($terminalStatus, $terminal->fresh()->status);
        }

        $pending = $this->draft($owner);
        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $this->actingAs($adviser)->post(route('admin.committee-requests.decide', $pending), [
            'status' => CommitteeRequest::STATUS_CANCELLED,
        ])->assertRedirect();
        $this->assertSame(CommitteeRequest::STATUS_CANCELLED, $pending->fresh()->status);
        $this->assertSame(1, $pending->activities()->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)->count());
    }

    public function test_sensitive_admin_can_link_fulfillment_but_executive_and_cross_committee_links_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);
        $operation = CommitteeRequest::factory()->create([
            'committee_key' => 'cfim',
            'created_by' => $this->member()->id,
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ]);
        $fulfillment = DocumentRequest::create([
            'kind' => 'request',
            'type' => 'document_access',
            'from_committee_key' => 'cfim',
            'to_committee_key' => 'chear',
            'created_by' => $this->member()->id,
            'subject' => 'Related document request',
            'purpose' => 'Fulfillment link fixture',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.committee-requests.fulfillment', $operation), [
            'document_request_id' => $fulfillment->id,
        ])->assertRedirect();
        $this->assertSame($fulfillment->id, $operation->fresh()->document_request_id);
        $this->assertSame(CommitteeRequest::STATUS_PENDING, $operation->fresh()->status);
        $this->assertSame(1, $operation->activities()->where('action', 'fulfillment_linked')->count());

        $executive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
        $this->actingAs($executive)->post(route('admin.committee-requests.fulfillment', $operation), [
            'document_request_id' => $fulfillment->id,
        ])->assertForbidden();
        $nonOwningMember = $this->member('chear');
        $this->actingAs($nonOwningMember)->post(route('admin.committee-requests.fulfillment', $operation), [
            'document_request_id' => $fulfillment->id,
        ])->assertForbidden();

        $unrelated = DocumentRequest::create([
            'kind' => 'request',
            'type' => 'document_access',
            'from_committee_key' => 'cads',
            'to_committee_key' => 'chear',
            'created_by' => $this->member('cads')->id,
            'subject' => 'Unrelated document request',
            'purpose' => 'Cross-committee rejection fixture',
            'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('admin.committee-requests.fulfillment', $operation), [
            'document_request_id' => $unrelated->id,
        ])->assertUnprocessable();
        $this->assertSame($fulfillment->id, $operation->fresh()->document_request_id);
        $this->assertSame(1, $operation->activities()->where('action', 'fulfillment_linked')->count());
    }
}
