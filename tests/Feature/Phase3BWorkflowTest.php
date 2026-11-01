<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase3BWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_submission_is_blocked_when_committee_authority_is_incomplete(): void
    {
        $submitter = $this->member('submitter@g.batstate-u.edu.ph', 'cfim', 'Member');

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertSessionHasErrors('committee');

        $this->assertDatabaseCount('committee_requests', 0);
    }

    public function test_adviser_can_configure_only_project_heads_and_facilitating_officers(): void
    {
        $adviser = $this->adviser();
        $projectHead = $this->member('reviewer@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $facilitatingOfficer = $this->member('approver@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $ordinaryMember = $this->member('ordinary@g.batstate-u.edu.ph', 'cfim', 'Member');

        $this->actingAs($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'committee_key' => 'cfim',
                'reviewer_ids' => [$projectHead->id, $ordinaryMember->id],
                'approver_ids' => [$facilitatingOfficer->id, $ordinaryMember->id],
            ])
            ->assertSessionHasErrors(['reviewer_ids.1', 'approver_ids.1']);

        $this->actingAs($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'committee_key' => 'cfim',
                'reviewer_ids' => [$projectHead->id],
                'approver_ids' => [$facilitatingOfficer->id],
            ])
            ->assertRedirect(route('admin.committee-workflow-authorities'));

        $this->assertDatabaseHas('committee_workflow_authorities', [
            'committee_key' => 'cfim',
            'stage' => 'review',
            'user_id' => $projectHead->id,
            'active' => true,
        ]);
        $this->assertDatabaseHas('committee_workflow_authorities', [
            'committee_key' => 'cfim',
            'stage' => 'approval',
            'user_id' => $facilitatingOfficer->id,
            'active' => true,
        ]);
    }

    public function test_workflow_authority_interface_is_adviser_only(): void
    {
        $member = $this->member('authority-member@g.batstate-u.edu.ph', 'cfim', 'Member');
        $executive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
        $legacy = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);

        $this->actingAs($member)->get(route('admin.committee-workflow-authorities'))->assertForbidden();
        $this->actingAs($executive)->get(route('admin.committee-workflow-authorities'))->assertForbidden();
        $this->actingAs($legacy)->get(route('admin.committee-workflow-authorities'))->assertForbidden();
    }

    public function test_authority_configuration_cannot_cross_committee_assignments(): void
    {
        $adviser = $this->adviser();
        $cfimProjectHead = $this->member('cross-reviewer@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $cadsApprover = $this->member('cross-approver@g.batstate-u.edu.ph', 'cads', 'Facilitating Officer');

        $this->actingAs($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'committee_key' => 'chear',
                'reviewer_ids' => [$cfimProjectHead->id],
                'approver_ids' => [$cadsApprover->id],
            ])
            ->assertSessionHasErrors(['reviewer_ids.0', 'approver_ids.0']);
    }

    public function test_configured_project_head_can_claim_and_route_to_a_configured_facilitating_officer(): void
    {
        $submitter = $this->member('submitter2@g.batstate-u.edu.ph', 'chear', 'Member');
        $reviewer = $this->member('reviewer2@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $approver = $this->member('approver2@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $reviewer, $approver);

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertRedirect();
        $request = CommitteeRequest::query()->firstOrFail();

        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.claim', $request))
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('review', $request->workflow_stage);
        $this->assertSame($reviewer->id, $request->assigned_to);
        $reviewStarted = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_REVIEW_STARTED)
            ->firstOrFail();
        $this->assertSame($reviewer->id, $reviewStarted->user_id);
        $this->assertSame(CommitteeRequest::STAGE_SUBMITTED, $reviewStarted->meta['from_stage']);
        $this->assertSame(CommitteeRequest::STAGE_REVIEW, $reviewStarted->meta['to_stage']);

        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'Complete and eligible for final approval.',
                'recommendation' => 'approve',
            ])
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('approval', $request->workflow_stage);
        $this->assertSame($approver->id, $request->approval_assignee_id);
        $this->assertSame('Facilitating Officer', $request->approval_position_snapshot);
        $this->assertNotNull($request->approval_assignment_id);
        $reviewCompleted = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_REVIEW_COMPLETED)
            ->firstOrFail();
        $this->assertSame($reviewer->id, $reviewCompleted->user_id);
        $this->assertSame(CommitteeRequest::STAGE_REVIEW, $reviewCompleted->meta['from_stage']);
        $this->assertSame(CommitteeRequest::STAGE_APPROVAL, $reviewCompleted->meta['to_stage']);
        $this->assertSame($approver->id, $reviewCompleted->meta['approval_assignee_id']);
    }

    public function test_only_the_snapshotted_facilitating_officer_can_make_the_final_decision(): void
    {
        $submitter = $this->member('submitter3@g.batstate-u.edu.ph', 'chear', 'Member');
        $reviewer = $this->member('reviewer3@g.batstate-u.edu.ph', 'cads', 'Project Head');
        $approver = $this->member('approver3@g.batstate-u.edu.ph', 'cads', 'Facilitating Officer');
        $otherApprover = $this->member('other-approver@g.batstate-u.edu.ph', 'cads', 'Facilitating Officer');
        $this->configure('cads', $reviewer, $approver, $otherApprover);
        $request = $this->routedRequest($submitter, $reviewer, $approver, 'cads');

        $this->actingAs($otherApprover)
            ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertForbidden();

        $this->actingAs($approver)
            ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertRedirect();

        $this->actingAs($approver)
            ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
        $this->assertNull($request->workflow_stage);
    }

    public function test_only_a_configured_project_head_with_an_active_assignment_can_review(): void
    {
        $submitter = $this->member('review-submit@g.batstate-u.edu.ph', 'cfim', 'Member');
        $configuredReviewer = $this->member('review-configured@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $unconfiguredReviewer = $this->member('review-unconfigured@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $wrongPosition = $this->member('review-position@g.batstate-u.edu.ph', 'cfim', 'Member');
        $approver = $this->member('review-approver@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $configuredReviewer, $approver);
        $request = $this->routedSubmission($submitter, 'cfim');

        foreach ([$unconfiguredReviewer, $wrongPosition] as $actor) {
            $this->actingAs($actor)
                ->post(route('member.committee-requests.claim', $request))
                ->assertForbidden();
        }

        UserCommitteeAssignment::query()
            ->where('user_id', $configuredReviewer->id)
            ->where('committee_key', 'cfim')
            ->update(['active' => false]);

        $this->actingAs($configuredReviewer)
            ->post(route('member.committee-requests.claim', $request))
            ->assertNotFound();
    }

    public function test_reviewer_assignment_options_exclude_non_project_heads_and_inactive_authorities(): void
    {
        $submitter = $this->member('assignment-submit@g.batstate-u.edu.ph', 'cfim', 'Member');
        $reviewer = $this->member('assignment-reviewer@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $ordinary = $this->member('assignment-ordinary@g.batstate-u.edu.ph', 'cfim', 'Member');
        $approver = $this->member('assignment-approver@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $reviewer, $approver);
        $request = $this->routedSubmission($submitter, 'cfim');

        $response = $this->actingAs($reviewer)->put(route('member.committee-requests.assignment.update', $request), [
            'assigned_to' => $ordinary->id,
        ]);

        $response->assertUnprocessable();
        $this->assertNull($request->refresh()->assigned_to);
    }

    public function test_self_review_is_denied_even_when_the_submitter_is_configured(): void
    {
        $submitter = $this->member('self-review@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $approver = $this->member('self-review-approver@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $submitter, $approver);

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertRedirect();
        $request = CommitteeRequest::query()->firstOrFail();

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.claim', $request))
            ->assertForbidden();
    }

    public function test_executive_and_legacy_admins_cannot_decide_a_phase3b_submission(): void
    {
        $submitter = $this->member('submitter4@g.batstate-u.edu.ph', 'chear', 'Member');
        $reviewer = $this->member('reviewer4@g.batstate-u.edu.ph', 'chear', 'Project Head');
        $approver = $this->member('approver4@g.batstate-u.edu.ph', 'chear', 'Facilitating Officer');
        $executive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
        $legacy = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $this->configure('chear', $reviewer, $approver);
        $request = $this->routedRequest($submitter, $reviewer, $approver, 'chear');

        $this->actingAs($executive)
            ->post(route('admin.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertForbidden();
        $this->actingAs($legacy)
            ->post(route('admin.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertForbidden();
    }

    public function test_losing_the_facilitating_officer_assignment_blocks_a_routed_approval(): void
    {
        $submitter = $this->member('submitter5@g.batstate-u.edu.ph', 'cads', 'Member');
        $reviewer = $this->member('reviewer5@g.batstate-u.edu.ph', 'cads', 'Project Head');
        $approver = $this->member('approver5@g.batstate-u.edu.ph', 'cads', 'Facilitating Officer');
        $this->configure('cads', $reviewer, $approver);
        $request = $this->routedRequest($submitter, $reviewer, $approver, 'cads');

        UserCommitteeAssignment::query()
            ->where('user_id', $approver->id)
            ->where('committee_key', 'cads')
            ->update(['position' => 'Member']);

        $this->actingAs($approver)
            ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertForbidden();
    }

    private function configure(string $committee, User $reviewer, User $approver, ?User $additionalApprover = null): void
    {
        $this->actingAs($this->adviser())
            ->put(route('admin.committee-workflow-authorities.update'), [
                'committee_key' => $committee,
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => array_values(array_filter([$approver->id, $additionalApprover?->id])),
            ])
            ->assertRedirect();
    }

    private function routedRequest(User $submitter, User $reviewer, User $approver, string $committee): CommitteeRequest
    {
        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', $committee), $this->submissionData($committee))
            ->assertRedirect();
        $request = CommitteeRequest::query()->latest('id')->firstOrFail();
        $this->actingAs($reviewer)->post(route('member.committee-requests.claim', $request))->assertRedirect();
        $this->actingAs($reviewer)->post(route('member.committee-requests.review.complete', $request), [
            'approval_assignee_id' => $approver->id,
            'review_note' => 'Reviewed.',
            'recommendation' => 'approve',
        ])->assertRedirect();

        return $request->refresh();
    }

    private function routedSubmission(User $submitter, string $committee): CommitteeRequest
    {
        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', $committee), $this->submissionData($committee))
            ->assertRedirect();

        return CommitteeRequest::query()->latest('id')->firstOrFail();
    }

    private function member(string $email, string $committee, string $position): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
            'position' => $position,
        ]);
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => $committee,
            'position' => $position,
            'active' => true,
        ]);

        return $user;
    }

    private function adviser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
            'admin_position' => null,
        ]);
    }

    /** @return array<string, string> */
    private function submissionData(string $committee): array
    {
        if ($committee === 'chear') {
            return [
                'submission_key' => (string) Str::uuid(),
                'org' => 'CHS Student Council',
                'assistance_type' => 'Event support',
                'event_date' => 'October 2026',
                'details' => 'A Phase 3B test submission.',
                'consent' => '1',
            ];
        }

        if ($committee === 'cads') {
            return [
                'submission_key' => (string) Str::uuid(),
                'document_type' => 'Memo',
                'document_link' => 'https://example.test/memo.pdf',
                'project_title' => 'Phase 3B test project',
                'position_category' => 'Student organization',
                'specified_position' => 'Officer',
                'finalization_status' => 'Draft',
                'consent' => '1',
            ];
        }

        return [
            'submission_key' => (string) Str::uuid(),
            'description' => 'A Phase 3B test submission.',
            'org' => 'CHS Student Council',
            'request_type' => 'Fund request',
            'amount' => '1250.00',
            'consent' => '1',
        ];
    }
}
