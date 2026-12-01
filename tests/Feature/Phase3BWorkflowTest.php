<?php

namespace Tests\Feature;

use App\Jobs\SendMemberEmail;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class Phase3BWorkflowTest extends TestCase
{
    use ProtectedActionFixtures;

    public function test_new_submission_is_blocked_when_committee_authority_is_incomplete(): void
    {
        $submitter = $this->member('submitter@g.batstate-u.edu.ph', 'cfim', 'Member');

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertSessionHasErrors('committee');

        $this->assertDatabaseCount('committee_requests', 0);
    }

    public function test_internal_request_uses_project_head_committee_member_facilitating_officer_sequence(): void
    {
        $requester = $this->member('three-stage-requester@g.batstate-u.edu.ph', 'cfim', 'Member');
        $projectHead = $this->member('three-stage-ph@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $reviewer = $this->member('three-stage-cm@g.batstate-u.edu.ph', 'cfim', 'Member');
        $unassignedReviewer = $this->member('three-stage-unassigned-cm@g.batstate-u.edu.ph', 'cfim', 'Member');
        $approver = $this->member('three-stage-fo@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);

        $this->actingAs($requester)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertRedirect();
        $request = CommitteeRequest::query()->firstOrFail();
        $this->assertSame(CommitteeRequest::STAGE_DRAFT, $request->workflow_stage);

        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $reviewer->id])
            ->assertForbidden();
        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $requester->id])
            ->assertUnprocessable();

        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $reviewer->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $request->refresh();
        $this->assertSame(CommitteeRequest::STAGE_COMMITTEE_REVIEW, $request->workflow_stage);
        $this->assertSame($reviewer->id, $request->assigned_to);
        $this->assertSame($projectHead->id, $request->projectHeadSubmitterId());
        $this->actingAs($unassignedReviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'Unassigned reviewers cannot review this request.',
            ])
            ->assertForbidden();
        $this->actingAs($reviewer)->get(route('member.committee-requests'))
            ->assertOk()
            ->assertSee('Committee Member review', false)
            ->assertSee('Committee Member reviewer', false)
            ->assertSee($reviewer->name, false)
            ->assertSee('Complete Committee Member review', false);

        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'Ready for decision.',
            ])
            ->assertForbidden();
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $reviewer->id,
                'review_note' => 'A reviewer cannot approve their own review.',
            ])
            ->assertUnprocessable();
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $projectHead->id,
                'review_note' => 'The Project Head submitter cannot approve this request.',
            ])
            ->assertUnprocessable();
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'Ready for decision.',
            ])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(CommitteeRequest::STAGE_APPROVAL, $request->refresh()->workflow_stage);
        $this->assertSame($reviewer->id, $request->reviewed_by);

        $this->actingAs($approver)
            ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
        $this->assertNull($request->completed_at);

        $this->actingAs($requester)
            ->post(route('member.committee-requests.complete', $request), ['resolution_notes' => 'Work delivered.'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
        $this->assertNotNull($request->completed_at);
    }

    public function test_committee_lifecycle_email_intents_use_only_the_existing_participants(): void
    {
        Bus::fake();
        config(['email-notifications.enabled' => true, 'mail.default' => 'array']);

        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $requester = $this->member("email-{$committee}-requester@example.test", $committee, 'Member');
            $projectHead = $this->member("email-{$committee}-head@example.test", $committee, 'Project Head');
            $reviewer = $this->member("email-{$committee}-reviewer@example.test", $committee, 'Member');
            $approver = $this->member("email-{$committee}-officer@example.test", $committee, 'Facilitating Officer');

            foreach ([$requester, $projectHead, $reviewer, $approver] as $member) {
                $member->forceFill(['email_verified_at' => now()])->save();
            }
            $this->configure($committee, $projectHead, $approver);

            $this->actingAs($requester)
                ->post(route('member.committee-requests.store', $committee), $this->submissionData($committee))
                ->assertRedirect();
            $request = CommitteeRequest::query()->where('created_by', $requester->id)->latest('id')->firstOrFail();

            $this->actingAs($projectHead)
                ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $reviewer->id])
                ->assertRedirect();
            $this->actingAs($reviewer)
                ->post(route('member.committee-requests.review.complete', $request), [
                    'approval_assignee_id' => $approver->id,
                    'review_note' => 'Verified synthetic review.',
                ])
                ->assertRedirect();
            $this->actingAs($approver)
                ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
                ->assertRedirect();
            $this->actingAs($requester)
                ->post(route('member.committee-requests.complete', $request), ['resolution_notes' => 'Verified synthetic completion.'])
                ->assertRedirect();

            $this->assertSame(3, DB::table('notification_emails')->where('user_id', $requester->id)->count());
            $this->assertSame(0, DB::table('notification_emails')->where('user_id', $projectHead->id)->count());
            $this->assertSame(3, DB::table('notification_emails')->where('user_id', $reviewer->id)->count());
            $this->assertSame(1, DB::table('notification_emails')->where('user_id', $approver->id)->count());
            $this->assertNotNull($request->fresh()->completed_at);
        }

        Bus::assertDispatchedTimes(SendMemberEmail::class, 21);
    }

    public function test_facilitating_officer_clarification_returns_new_internal_request_to_its_assigned_committee_member(): void
    {
        $requester = $this->member('clarification-requester@g.batstate-u.edu.ph', 'cfim', 'Member');
        $projectHead = $this->member('clarification-ph@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $reviewer = $this->member('clarification-cm@g.batstate-u.edu.ph', 'cfim', 'Member');
        $approver = $this->member('clarification-fo@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);

        $this->actingAs($requester)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertRedirect();
        $request = CommitteeRequest::query()->firstOrFail();

        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $reviewer->id])
            ->assertRedirect();
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'Ready for the FO decision.',
            ])
            ->assertRedirect();

        $this->actingAs($approver)
            ->post(route('member.committee-requests.comments.store', $request), [
                'kind' => 'clarification',
                'body' => 'Please check the attached calculation.',
            ])
            ->assertRedirect();

        $request->refresh();
        $clarification = $request->activities()->where('action', CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED)->firstOrFail();
        $this->assertSame(CommitteeRequest::STAGE_COMMITTEE_REVIEW, $request->workflow_stage);
        $this->assertSame($reviewer->id, $request->assigned_to);
        $this->assertNull($request->approval_assignee_id);
        $this->assertSame(CommitteeRequest::STAGE_COMMITTEE_REVIEW, $clarification->meta['to_stage']);
    }

    public function test_assigned_committee_member_must_still_have_an_active_assignment_to_review(): void
    {
        $requester = $this->member('inactive-cm-requester@g.batstate-u.edu.ph', 'cfim', 'Member');
        $projectHead = $this->member('inactive-cm-ph@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $reviewer = $this->member('inactive-cm-reviewer@g.batstate-u.edu.ph', 'cfim', 'Member');
        $approver = $this->member('inactive-cm-fo@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);

        $this->actingAs($requester)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertRedirect();
        $request = CommitteeRequest::query()->firstOrFail();
        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $reviewer->id])
            ->assertRedirect();

        UserCommitteeAssignment::query()
            ->where('user_id', $reviewer->id)
            ->where('committee_key', 'cfim')
            ->update(['active' => false]);

        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'An inactive reviewer cannot complete this step.',
            ])
            // Without an active assignment the request is no longer visible: a concealed 404.
            ->assertNotFound();
        $this->assertSame(CommitteeRequest::STAGE_COMMITTEE_REVIEW, $request->fresh()->workflow_stage);
    }

    public function test_adviser_can_configure_only_project_heads_and_facilitating_officers(): void
    {
        $adviser = $this->adviser();
        $projectHead = $this->member('reviewer@g.batstate-u.edu.ph', 'cfim', 'Project Head');
        $facilitatingOfficer = $this->member('approver@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $ordinaryMember = $this->member('ordinary@g.batstate-u.edu.ph', 'cfim', 'Member');

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
                'committee_key' => 'cfim',
                'reviewer_ids' => [$projectHead->id, $ordinaryMember->id],
                'approver_ids' => [$facilitatingOfficer->id, $ordinaryMember->id],
            ])
            ->assertSessionHasErrors(['reviewer_ids.1', 'approver_ids.1']);

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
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

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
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

        $request = $this->routedSubmission($submitter, 'cfim');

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
        UserCommitteeAssignment::create([
            'user_id' => $submitter->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);
        $approver = $this->member('self-review-approver@g.batstate-u.edu.ph', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $submitter, $approver);

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', 'cfim'), $this->submissionData('cfim'))
            ->assertRedirect();
        $request = CommitteeRequest::query()->firstOrFail();

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $submitter->id])
            ->assertUnprocessable();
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
        $this->signInBound($this->adviser())
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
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
        // Approved flow: the configured Project Head submits to an assigned Committee Member,
        // who completes the review and hands the request to the Facilitating Officer.
        $committeeMember = $this->member('routed-cm-'.$request->id.'@g.batstate-u.edu.ph', $committee, 'Member');
        $this->actingAs($reviewer)->post(route('member.committee-requests.submit', $request), [
            'assigned_reviewer_id' => $committeeMember->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($committeeMember)->post(route('member.committee-requests.review.complete', $request), [
            'approval_assignee_id' => $approver->id,
            'review_note' => 'Reviewed.',
            'recommendation' => 'approve',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(CommitteeRequest::STAGE_APPROVAL, $request->refresh()->workflow_stage);

        return $request->refresh();
    }

    private function routedSubmission(User $submitter, string $committee): CommitteeRequest
    {
        $data = $this->submissionData($committee);
        $request = CommitteeRequest::create([
            'committee_key' => $committee,
            'kind' => $committee === 'cads' ? CommitteeRequest::KIND_TRACKING : ($committee === 'chear' ? CommitteeRequest::KIND_ASSISTANCE : CommitteeRequest::KIND_FUNDS),
            'submission_key' => $data['submission_key'],
            'created_by' => $submitter->id,
            'subject' => 'Legacy workflow submission',
            'payload' => ['requesting_officer' => $submitter->name],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ]);
        CommitteeRequestActivity::create([
            'committee_request_id' => $request->id,
            'user_id' => $submitter->id,
            'action' => CommitteeRequestActivity::ACTION_SUBMITTED,
            'meta' => ['workflow_stage' => CommitteeRequest::STAGE_SUBMITTED],
        ]);

        return $request;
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
