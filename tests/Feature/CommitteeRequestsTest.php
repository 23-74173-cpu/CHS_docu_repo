<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class CommitteeRequestsTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $committee, string $suffix = '', ?string $position = null): User
    {
        return User::create([
            'name' => 'Member '.$committee.$suffix,
            'email' => 'member.'.$committee.$suffix.'@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
            'position' => $position,
        ]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin User',
            'email' => 'admin@g.batstate-u.edu.ph',
            'password' => 'admin-pass-1',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function assign(User $user, string $committee, string $position = 'Member'): void
    {
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => $committee,
            'position' => $position,
            'active' => true,
        ]);
    }

    public function test_guests_are_redirected_to_login_with_the_request_destination(): void
    {
        $response = $this->get(route('member.committee-requests.create', 'cfim'));

        $response->assertRedirect(route('login'));
        $this->assertStringContainsString('/member/committee-requests/cfim/create', (string) session('url.intended'));
    }

    public function test_committee_request_empty_state_distinguishes_empty_queue_from_filtered_no_matches(): void
    {
        $member = $this->member('cfim');

        $this->actingAs($member)->get('/member/committee-requests')
            ->assertOk()
            ->assertSee('No submissions yet', false)
            ->assertDontSee('No matching submissions', false)
            ->assertDontSee('Reset filters', false);

        $this->actingAs($member)->get('/member/committee-requests?q=missing')
            ->assertOk()
            ->assertSee('No matching submissions', false)
            ->assertSee('Clear filters', false)
            ->assertDontSee('Reset filters', false);
    }

    public function test_committee_request_detail_exposes_reference_stage_assignees_and_next_step(): void
    {
        $member = $this->member('cfim');
        $request = CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => 'committee-detail-next-step-1',
            'created_by' => $member->id,
            'subject' => 'Funding request',
            'payload' => ['description' => 'Funding detail.'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ]);

        $this->actingAs($member)->get(route('member.committee-requests.show', $request))
            ->assertOk()
            ->assertSee($request->reference(), false)
            ->assertSee('Submitted', false)
            ->assertSee('PH Review', false)
            ->assertSee('Follow the recorded workflow and review the assigned officers below.', false);

    }

    #[DataProvider('requestCommittees')]
    public function test_login_returns_a_member_to_the_intended_request_form(string $committee): void
    {
        $member = $this->member('chear');

        $target = route('member.committee-requests.create', $committee);
        $this->get(route('guest-forms.redirect', $committee))->assertRedirect($target);
        $this->get($target)
            ->assertRedirect(route('login'));

        $login = $this->post('/login', [
            'email' => $member->email,
            'password' => 'member-pass-1',
        ]);
        $login->assertRedirect($target);

        $this->withCookie(config('session.cookie'), $login->getCookie(config('session.cookie'))->getValue())
            ->get($target)
            ->assertOk()->assertViewHas('committee', $committee);
    }

    public static function requestCommittees(): array
    {
        return ['cfim' => ['cfim'], 'chear' => ['chear'], 'cads' => ['cads']];
    }

    public function test_public_landing_links_to_authenticated_internal_requests(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('id="uimConfirmModal"', false)
            ->assertSee('data-confirm-icon="login"', false)
            ->assertSee('js/uim-confirm.js', false)
            ->assertSee('function lockScroll(on)', false)
            ->assertDontSee('requestLoginWrap', false);

        $confirmScript = file_get_contents(public_path('js/uim-confirm.js'));
        $this->assertStringContainsString('Log in to submit a request', $confirmScript);
        $this->assertStringContainsString('Your session expired', $confirmScript);
        $this->assertStringContainsString('Account not authorized', $confirmScript);
        $this->assertStringContainsString('Sign in with an authorized CHS Student Council account to continue.', $confirmScript);
        $this->assertStringContainsString('Not now', $confirmScript);
        $this->assertStringContainsString('Log in to continue', $confirmScript);
        // Both public entry templates use ordinary links; internal gates above stay intact.
        $response->assertSee('INTERNAL_REQUEST_TARGETS', false)
            ->assertSee('Sign in to request', false)
            ->assertDontSee('GUEST_FORM_ROUTE_TEMPLATE', false)
            ->assertDontSee('guestFormTarget(', false)
            ->assertDontSee('data-open-request=', false);
        $this->assertSame(2, substr_count((string) $response->getContent(), 'esc(internalRequestTarget('));
    }

    public function test_login_redirect_parameter_returns_a_member_to_the_selected_request_form(): void
    {
        $member = $this->member('cfim');
        $this->assign($member, 'cfim');
        $target = route('member.committee-requests.create', 'cfim', false);

        $this->get(route('login', ['redirect' => $target]))
            ->assertOk();

        $this->assertSame($target, session('url.intended'));

        $this->post(route('login.store'), [
            'email' => $member->email,
            'password' => 'member-pass-1',
        ])->assertRedirect($target);
    }

    public function test_login_redirect_parameter_rejects_external_destinations(): void
    {
        $this->get(route('login', ['redirect' => 'https://example.test/phishing']))
            ->assertOk()
            ->assertSessionMissing('url.intended');
    }

    public function test_members_can_submit_to_another_committee(): void
    {
        $this->actingAs($this->member('chear'))
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertOk()
            ->assertSee('Save request draft', false)
            ->assertSee('Project Head submits the draft', false);
    }

    #[DataProvider('requestCommittees')]
    public function test_unassigned_members_are_denied_request_creation(string $committee): void
    {
        $member = User::create([
            'name' => 'Unassigned member',
            'email' => 'unassigned@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
        ]);

        $target = route('member.committee-requests.create', $committee);
        $this->actingAs($member)->get(route('guest-forms.redirect', $committee))->assertRedirect($target);
        $this->get($target)
            ->assertForbidden();
    }

    public function test_administrators_can_open_request_creation_with_full_access(): void
    {
        $this->actingAs($this->admin())
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertOk()
            ->assertSee('CFIM request', false);
    }

    public function test_administrators_can_submit_request_creation_through_the_existing_policy(): void
    {
        Storage::fake('documents');
        $admin = $this->admin();
        $this->configureAuthorities('cfim');
        $this->assign($this->member('cfim', '-submission-reviewer'), 'cfim');

        $this->actingAs($admin)->post(route('member.committee-requests.store', 'cfim'), [
            'submission_key' => '8f3e4b2a-6750-49dc-9d7a-5d8af9e4d0a3',
            'description' => 'Request funding for the council activity.',
            'org' => 'CHS Student Council',
            'request_type' => 'Fund request',
            'amount' => '1250.00',
            'consent' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('committee_requests', [
            'created_by' => $admin->id,
            'committee_key' => 'cfim',
        ]);
    }

    public function test_member_request_is_saved_as_a_draft_and_is_idempotent(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim');
        $this->configureAuthorities('cfim');
        $this->assign($this->member('cfim', '-submission-reviewer'), 'cfim');
        $submissionKey = '8f3e4b2a-6750-49dc-9d7a-5d8af9e4d0a1';
        $data = [
            'submission_key' => $submissionKey,
            'description' => 'Request funding for the council activity.',
            'org' => 'CHS Student Council',
            'request_type' => 'Fund request',
            'amount' => '1250.00',
            'consent' => '1',
        ];

        $this->actingAs($member)->post(route('member.committee-requests.store', 'cfim'), $data)->assertRedirect();
        $this->actingAs($member)->post(route('member.committee-requests.store', 'cfim'), $data)->assertRedirect();

        $this->assertDatabaseCount('committee_requests', 1);
        $this->assertDatabaseHas('committee_requests', [
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'created_by' => $member->id,
            'submission_key' => $submissionKey,
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_DRAFT,
        ]);
        $this->assertDatabaseHas('committee_request_activities', [
            'action' => CommitteeRequestActivity::ACTION_DRAFT_CREATED,
            'user_id' => $member->id,
        ]);
        $this->assertSame(1, CommitteeRequestActivity::query()
            ->where('committee_request_id', CommitteeRequest::sole()->id)
            ->where('user_id', $member->id)
            ->where('action', CommitteeRequestActivity::ACTION_DRAFT_CREATED)
            ->count());
    }

    public function test_cads_submission_requires_consent_and_keeps_secretariat_remarks_private(): void
    {
        $submitter = $this->member('cfim');
        $cadsMember = $this->member('cads', '-member');
        $this->assign($cadsMember, 'cads');
        $secretariat = $this->member('cads', '-secretariat', 'Secretary General / Facilitating Officer');
        $this->configureAuthorities('cads');

        $data = [
            'submission_key' => '8f3e4b2a-6750-49dc-9d7a-5d8af9e4d0a2',
            'document_type' => 'Project proposal',
            'document_link' => 'https://example.test/project-proposal.pdf',
            'project_title' => 'Student leadership project',
            'position_category' => 'Student organization',
            'specified_position' => 'Project officer',
            'finalization_status' => 'Final',
        ];

        $this->actingAs($submitter)->post(route('member.committee-requests.store', 'cads'), $data)
            ->assertSessionHasErrors('consent');

        $this->actingAs($submitter)->post(route('member.committee-requests.store', 'cads'), $data + ['consent' => '1'])
            ->assertRedirect();
        $request = CommitteeRequest::firstOrFail();

        $activitiesBeforeDeniedRemarks = $request->activities()->count();
        $this->actingAs($cadsMember)->put(route('member.committee-requests.remarks.update', $request), [
            'secretariat_remarks' => 'Not allowed',
        ])->assertForbidden();
        $this->assertSame($activitiesBeforeDeniedRemarks, $request->activities()->count());

        $this->actingAs($secretariat)->put(route('member.committee-requests.remarks.update', $request), [
            'secretariat_remarks' => 'Verified by Secretariat.',
        ])->assertRedirect();
        $this->assertSame('Verified by Secretariat.', $request->refresh()->secretariat_remarks);
        $remarksEvent = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_REMARKS_UPDATED)
            ->firstOrFail();
        $this->assertSame($secretariat->id, $remarksEvent->user_id);
    }

    public function test_only_the_target_committee_can_decide_an_operational_request(): void
    {
        $submitter = $this->member('cfim');
        $wrongCommittee = $this->member('chear', '-wrong');
        $target = $this->member('cads', '-target', 'Facilitating Officer');
        $reviewer = $this->member('cads', '-reviewer', 'Project Head');
        $this->configureAuthorities('cads', $reviewer, $target);

        $request = $this->submission($submitter, 'cads', 'Protected decision');
        $assignment = UserCommitteeAssignment::query()->where('user_id', $target->id)->where('committee_key', 'cads')->firstOrFail();
        $request->update([
            'workflow_stage' => CommitteeRequest::STAGE_APPROVAL,
            'approval_assignee_id' => $target->id,
            'approval_assignment_id' => $assignment->id,
            'approval_position_snapshot' => 'Facilitating Officer',
            'approval_assigned_at' => now(),
        ]);

        $this->actingAs($submitter)->post(route('member.committee-requests.decide', $request), [
            'status' => 'approved',
        ])->assertForbidden();

        $this->actingAs($wrongCommittee)->post(route('member.committee-requests.decide', $request), [
            'status' => 'approved',
        ])->assertNotFound();
        $this->actingAs($target)->post(route('member.committee-requests.decide', $request), [
            'status' => 'approved',
        ])->assertRedirect();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
        $this->assertSame(1, $submitter->notifications()->count());
        $decisionEvents = $request->activities()->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)->get();
        $this->assertCount(1, $decisionEvents);
        $this->assertSame($target->id, $decisionEvents->sole()->user_id);
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $decisionEvents->sole()->meta['status']);

        $beforeReplay = [
            'request' => $request->fresh()->getAttributes(),
            'activities' => CommitteeRequestActivity::query()
                ->where('committee_request_id', $request->id)
                ->orderBy('id')
                ->get()
                ->map(fn (CommitteeRequestActivity $activity): array => $activity->getAttributes())
                ->all(),
            'notifications' => $submitter->notifications()->orderBy('id')->get()->map(
                fn (DatabaseNotification $notification): array => $notification->getAttributes()
            )->all(),
        ];
        $this->actingAs($target)->post(route('member.committee-requests.decide', $request), [
            'status' => 'approved',
        ])->assertForbidden();
        $this->assertSame($beforeReplay, [
            'request' => $request->fresh()->getAttributes(),
            'activities' => CommitteeRequestActivity::query()
                ->where('committee_request_id', $request->id)
                ->orderBy('id')
                ->get()
                ->map(fn (CommitteeRequestActivity $activity): array => $activity->getAttributes())
                ->all(),
            'notifications' => $submitter->notifications()->orderBy('id')->get()->map(
                fn (DatabaseNotification $notification): array => $notification->getAttributes()
            )->all(),
        ]);
    }

    public function test_member_cannot_probe_another_committee_request_by_id(): void
    {
        $submitter = $this->member('cfim');
        $request = $this->submission($submitter, 'cfim', 'Private request');
        $outsider = $this->member('chear', '-outsider');

        $this->actingAs($outsider)
            ->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])
            ->assertNotFound();
    }

    public function test_destination_member_cannot_assign_an_unconfigured_reviewer(): void
    {
        $submitter = $this->member('cfim');
        $reviewer = $this->member('cads', '-reviewer');
        $firstAssignee = $this->member('cads', '-first');
        $this->assign($reviewer, 'cads', 'CADS reviewer');
        $this->assign($firstAssignee, 'cads', 'CADS officer');
        $request = $this->submission($submitter, 'cads', 'Assignable request');

        $this->actingAs($reviewer)->put(route('member.committee-requests.assignment.update', $request), [
            'assigned_to' => $firstAssignee->id,
        ])->assertForbidden();

        $this->assertNull($request->refresh()->assigned_to);
    }

    public function test_assignment_requires_destination_committee_authority_and_eligible_assignee(): void
    {
        $submitter = $this->member('cfim');
        $wrongCommittee = $this->member('chear', '-wrong');
        $notAssigned = $this->member('chear', '-not-assigned');
        $request = $this->submission($submitter, 'cads', 'Protected assignment');

        $this->actingAs($wrongCommittee)
            ->put(route('member.committee-requests.assignment.update', $request), ['assigned_to' => $notAssigned->id])
            ->assertNotFound();

        $this->actingAs($this->member('cads', '-reviewer'))
            ->put(route('member.committee-requests.assignment.update', $request), ['assigned_to' => $notAssigned->id])
            ->assertForbidden();

        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $request->update(['workflow_stage' => CommitteeRequest::STAGE_COMMITTEE_REVIEW]);
        $this->actingAs($adviser)
            ->put(route('admin.committee-requests.assignment.update', $request), ['assigned_to' => $notAssigned->id])
            ->assertUnprocessable();

        $this->assertNull($request->refresh()->assigned_to);
    }

    public function test_multi_committee_member_without_project_head_authority_cannot_be_assigned(): void
    {
        $submitter = $this->member('cfim');
        $reviewer = $this->member('cads', '-reviewer');
        $multiCommittee = $this->member('chear', '-multi');
        $this->assign($reviewer, 'cads');
        $this->assign($multiCommittee, 'chear');
        $this->assign($multiCommittee, 'cads');
        $request = $this->submission($submitter, 'cads', 'Multi-committee assignment');

        $this->actingAs($reviewer)->put(route('member.committee-requests.assignment.update', $request), [
            'assigned_to' => $multiCommittee->id,
        ])->assertForbidden();

        $this->assertNull($request->refresh()->assigned_to);
    }

    public function test_administrator_cannot_assign_an_unconfigured_destination_member(): void
    {
        $submitter = $this->member('cfim');
        $assignee = $this->member('cads', '-admin-assignee');
        $this->assign($assignee, 'cads', 'CADS officer');
        $request = $this->submission($submitter, 'cads', 'Admin assignment');

        $this->actingAs($this->admin())->put(route('admin.committee-requests.assignment.update', $request), [
            'assigned_to' => $assignee->id,
        ])->assertForbidden();

        $this->assertNull($request->refresh()->assigned_to);
    }

    public function test_due_dates_are_logged_and_overdue_filter_only_returns_pending_requests(): void
    {
        $this->travelTo('2026-10-11 12:00:00');
        $submitter = $this->member('cfim');
        $reviewer = $this->member('cads', '-reviewer');
        $this->assign($reviewer, 'cads');
        $overdue = $this->submission($submitter, 'cads', 'Overdue request');
        $upcoming = $this->submission($submitter, 'cads', 'Upcoming request');

        $this->actingAs($reviewer)->put(route('member.committee-requests.deadline.update', $overdue), [
            'due_at' => '2026-10-10T12:00',
        ])->assertRedirect();
        $this->actingAs($reviewer)->put(route('member.committee-requests.deadline.update', $upcoming), [
            'due_at' => '2026-10-12T12:00',
        ])->assertRedirect();
        $upcoming->update(['status' => CommitteeRequest::STATUS_APPROVED]);

        $response = $this->actingAs($reviewer)->get('/member/committee-requests?overdue=1');

        $response->assertOk()->assertSee('Overdue request', false)->assertDontSee('Upcoming request', false);
        $this->assertNotNull($overdue->refresh()->due_at);
        $this->assertDatabaseHas('committee_request_activities', [
            'committee_request_id' => $overdue->id,
            'action' => CommitteeRequestActivity::ACTION_DEADLINE_UPDATED,
        ]);
        $this->assertSame(2, $submitter->notifications()->count());
        $this->travelBack();
    }

    public function test_participants_can_comment_and_request_clarification_but_outsiders_cannot(): void
    {
        $submitter = $this->member('cfim');
        $reviewer = $this->member('cads', '-reviewer', 'Project Head');
        $outsider = $this->member('chear', '-outsider');
        $this->configureAuthorities('cads', $reviewer);
        $request = $this->submission($submitter, 'cads', 'Discussion request');
        $request->update([
            'workflow_stage' => CommitteeRequest::STAGE_REVIEW,
            'assigned_to' => $reviewer->id,
        ]);

        $this->actingAs($reviewer)->post(route('member.committee-requests.comments.store', $request), [
            'kind' => 'clarification',
            'body' => 'Please provide the final reference number.',
        ])->assertRedirect();
        $this->actingAs($submitter)->post(route('member.committee-requests.comments.store', $request), [
            'kind' => 'comment',
            'body' => 'The final reference number is REF-42.',
        ])->assertRedirect();

        $this->assertSame(1, $submitter->notifications()->count());
        $this->assertSame(1, $reviewer->notifications()->count());

        $activitiesBeforeDeniedComment = $request->activities()->count();
        $this->actingAs($outsider)
            ->post(route('member.committee-requests.comments.store', $request), ['kind' => 'comment', 'body' => 'No access'])
            ->assertNotFound();
        $this->assertSame($activitiesBeforeDeniedComment, $request->activities()->count());

        $this->assertDatabaseHas('committee_request_activities', [
            'committee_request_id' => $request->id,
            'action' => CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED,
        ]);
        $this->assertDatabaseHas('committee_request_activities', [
            'committee_request_id' => $request->id,
            'action' => CommitteeRequestActivity::ACTION_COMMENT_ADDED,
        ]);
        $this->assertSame(2, $request->activities()->count());
        $clarificationEvent = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_CLARIFICATION_REQUESTED)
            ->firstOrFail();
        $commentEvent = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_COMMENT_ADDED)
            ->firstOrFail();
        $this->assertSame($reviewer->id, $clarificationEvent->user_id);
        $this->assertSame($submitter->id, $commentEvent->user_id);
    }

    public function test_approved_request_can_be_completed_by_destination_member_without_changing_decision(): void
    {
        $submitter = $this->member('cfim');
        $reviewer = $this->member('cads', '-reviewer');
        $this->assign($reviewer, 'cads');
        $request = $this->submission($submitter, 'cads', 'Completable request');
        $request->update([
            'status' => CommitteeRequest::STATUS_APPROVED,
            'decided_by' => $reviewer->id,
            'decided_at' => now(),
        ]);

        $this->actingAs($reviewer)->post(route('member.committee-requests.complete', $request), [
            'resolution_notes' => 'Work completed and archived.',
        ])->assertRedirect();

        $request->refresh();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->status);
        $this->assertNotNull($request->completed_at);
        $this->assertSame('Work completed and archived.', $request->resolution_notes);
        $this->assertSame(1, $submitter->notifications()->count());
        $this->assertDatabaseHas('committee_request_activities', [
            'committee_request_id' => $request->id,
            'action' => CommitteeRequestActivity::ACTION_COMPLETED,
        ]);
    }

    public function test_pending_request_cannot_be_completed(): void
    {
        $submitter = $this->member('cfim');
        $reviewer = $this->member('cads', '-reviewer');
        $this->assign($reviewer, 'cads');
        $request = $this->submission($submitter, 'cads', 'Pending request');

        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.complete', $request), ['resolution_notes' => 'Too soon'])
            ->assertForbidden();
    }

    private function configureAuthorities(string $committee, ?User $reviewer = null, ?User $approver = null): void
    {
        $reviewer ??= $this->member($committee, '-configured-reviewer', 'Project Head');
        $approver ??= $this->member($committee, '-configured-approver', 'Facilitating Officer');
        $this->assign($reviewer, $committee, 'Project Head');
        $this->assign($approver, $committee, 'Facilitating Officer');
        $adviser = User::create([
            'name' => 'Phase 3B Adviser',
            'email' => 'phase3b-adviser-'.$committee.'@g.batstate-u.edu.ph',
            'password' => 'admin-pass-1',
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'admin-pass-1',
                'committee_key' => $committee,
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ])
            ->assertRedirect();
    }

    private function submission(User $creator, string $committee, string $subject): CommitteeRequest
    {
        return CommitteeRequest::create([
            'committee_key' => $committee,
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => (string) Str::uuid(),
            'created_by' => $creator->id,
            'subject' => $subject,
            'payload' => ['description' => 'Test submission'],
            'status' => CommitteeRequest::STATUS_PENDING,
        ]);
    }

    public function test_committee_request_search_is_in_header_and_overdue_state_is_preserved(): void
    {
        $member = $this->member('cfim');

        $this->actingAs($member)->get('/member/committee-requests?q=invoice&overdue=1')
            ->assertOk()
            ->assertSee('id="member-committee-request-search"', false)
            ->assertSee('placeholder="Search committee requests"', false)
            ->assertSee('name="overdue" value="1"', false)
            ->assertDontSee('<label for="q">Search subject</label>', false);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/committee-requests?q=invoice&committee=cfim&overdue=1')
            ->assertOk()
            ->assertSee('id="admin-committee-request-search"', false)
            ->assertSee('data-header-search', false)
            ->assertSee('name="committee"', false)
            ->assertSee('name="overdue" value="1"', false);
    }

    public function test_member_committee_request_filters_can_return_only_the_results_fragment(): void
    {
        $cfimMember = $this->member('cfim');
        $this->submission($cfimMember, 'cfim', 'CFIM activity funds');
        $chearMember = $this->member('chear');
        $this->submission($chearMember, 'chear', 'CHEAR medical mission');

        $response = $this->actingAs($cfimMember)
            ->withHeader('X-UIM-Fragment', 'committee-request-results')
            ->get('/member/committee-requests?q=activity&status=pending');

        $response->assertOk()
            ->assertSee('data-committee-request-results', false)
            ->assertSee('data-topbar-sort', false)
            ->assertDontSee('title="Sort submissions"', false)
            ->assertSee('CFIM activity funds', false)
            ->assertDontSee('CHEAR medical mission', false)
            ->assertDontSee('memberCrFiltersLabel', false);
    }

    public function test_admin_committee_request_filters_can_return_only_the_results_fragment(): void
    {
        $cfimMember = $this->member('cfim');
        $this->submission($cfimMember, 'cfim', 'CFIM activity funds');
        $chearMember = $this->member('chear');
        $this->submission($chearMember, 'chear', 'CHEAR medical mission');

        $response = $this->actingAs($this->admin())
            ->withHeader('X-UIM-Fragment', 'committee-request-results')
            ->get('/admin/committee-requests?committee=cfim&status=pending&q=activity');

        $response->assertOk()
            ->assertSee('data-committee-request-results', false)
            ->assertSee('data-topbar-sort', false)
            ->assertDontSee('title="Sort submissions"', false)
            ->assertSee('CFIM activity funds', false)
            ->assertDontSee('CHEAR medical mission', false)
            ->assertDontSee('adminCrFiltersLabel', false);
    }

    public function test_committee_request_date_filters_are_inclusive_scoped_and_preserved(): void
    {
        $cfimMember = $this->member('cfim', '-date-filter');
        $otherMember = $this->member('chear', '-date-filter');
        $first = $this->submission($cfimMember, 'cfim', 'Boundary start request');
        $last = $this->submission($cfimMember, 'cfim', 'Boundary end request');
        $before = $this->submission($cfimMember, 'cfim', 'Before date request');
        $outside = $this->submission($cfimMember, 'cfim', 'Outside date request');
        $other = $this->submission($otherMember, 'chear', 'Other committee private request');
        $first->forceFill(['created_at' => '2026-03-10 00:00:00'])->save();
        $last->forceFill(['created_at' => '2026-03-12 23:59:59'])->save();
        $before->forceFill(['created_at' => '2026-03-09 23:59:59'])->save();
        $outside->forceFill(['created_at' => '2026-03-13 00:00:00'])->save();
        $other->forceFill(['created_at' => '2026-03-11 12:00:00'])->save();

        $base = '/member/committee-requests';
        $this->actingAs($cfimMember)->get($base.'?date_from=2026-03-10')
            ->assertOk()->assertSee('Boundary start request', false)->assertSee('Outside date request', false)
            ->assertDontSee('Before date request', false)->assertDontSee('Other committee private request', false);
        $this->actingAs($cfimMember)->get($base.'?date_to=2026-03-12')
            ->assertOk()->assertSee('Boundary end request', false)->assertDontSee('Outside date request', false);
        $both = $this->actingAs($cfimMember)->get($base.'?date_from=2026-03-10&date_to=2026-03-12');
        $both->assertOk()->assertSee('Boundary start request', false)->assertSee('Boundary end request', false)
            ->assertDontSee('Before date request', false)->assertDontSee('Outside date request', false)
            ->assertDontSee('Other committee private request', false)
            ->assertSee('date_from=2026-03-10', false);

        for ($index = 0; $index < 11; $index++) {
            $this->submission($cfimMember, 'cfim', 'In-range pagination request '.$index)
                ->forceFill(['created_at' => '2026-03-11 12:00:00'])->save();
        }

        $pageTwo = $this->actingAs($cfimMember)->get($base.'?date_from=2026-03-10&date_to=2026-03-12&page=2');
        $pageTwo
            ->assertOk()->assertSee('Boundary start request', false)->assertDontSee('Boundary end request', false)
            ->assertDontSee('Outside date request', false)->assertDontSee('Other committee private request', false)
            ->assertSee('date_from=2026-03-10', false)->assertSee('date_to=2026-03-12', false)
            ->assertSee('13 submissions', false);

        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        $document->loadHTML($pageTwo->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);
        $this->assertSame('2', $xpath->evaluate('normalize-space(//*[@id="committeeRequestResults"]//*[@aria-current="page"])'));
        $this->assertSame(1, (int) $xpath->evaluate('count(//*[@id="committeeRequestResults"]//*[@data-request-card])'));

        $this->actingAs($cfimMember)->withHeader('X-UIM-Fragment', 'committee-request-results')
            ->get($base.'?date_from=2026-03-10&date_to=2026-03-12')
            ->assertOk()->assertSee('Boundary end request', false)->assertDontSee('Other committee private request', false);
        $this->actingAs($cfimMember)->get($base.'?date_from=not-a-date')->assertSessionHasErrors('date_from');
        $this->actingAs($cfimMember)->get($base.'?date_from=2026-03-13&date_to=2026-03-12')->assertSessionHasErrors();
    }

    public function test_member_start_request_uses_a_committee_picker_modal(): void
    {
        $member = $this->member('cfim');
        $this->assign($member, 'cfim');

        $response = $this->actingAs($member)->get(route('member.committee-requests'));

        $response->assertOk()
            ->assertSee('data-open-modal="committeePickerModal"', false)
            ->assertSee('id="committeePickerModal"', false)
            ->assertSee(route('member.committee-requests.create', 'cfim'), false)
            ->assertSee(route('member.committee-requests.create', 'chear'), false)
            ->assertSee(route('member.committee-requests.create', 'cads'), false);
        $this->assertSame(1, substr_count($response->getContent(), 'data-open-modal="committeePickerModal"'));
    }

    public function test_admin_list_has_no_committee_picker_modal(): void
    {
        $this->actingAs($this->admin())->get(route('admin.committee-requests'))
            ->assertOk()
            ->assertDontSee('committeePickerModal', false);
    }

    public function test_workflow_assignment_and_approval_reassignment_are_audited_once_with_actor_attribution(): void
    {
        $submitter = $this->member('cfim', '-audit-submitter');
        $reviewer = $this->member('cads', '-audit-reviewer', 'Project Head');
        $firstApprover = $this->member('cads', '-audit-approver-one', 'Facilitating Officer');
        $replacementApprover = $this->member('cads', '-audit-approver-two', 'Facilitating Officer');
        $this->assign($reviewer, 'cads', 'Project Head');
        $this->assign($firstApprover, 'cads', 'Facilitating Officer');
        $this->assign($replacementApprover, 'cads', 'Facilitating Officer');
        $firstAssignment = UserCommitteeAssignment::query()
            ->where('user_id', $firstApprover->id)
            ->where('committee_key', 'cads')
            ->firstOrFail();
        $replacementAssignment = UserCommitteeAssignment::query()
            ->where('user_id', $replacementApprover->id)
            ->where('committee_key', 'cads')
            ->firstOrFail();
        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $this->signInBound($adviser)->put(route('admin.committee-workflow-authorities.update'), [
            'actor_password' => 'password',
            'committee_key' => 'cads',
            'reviewer_ids' => [$reviewer->id],
            'approver_ids' => [$firstApprover->id, $replacementApprover->id],
        ])->assertRedirect();
        $request = $this->submission($submitter, 'cads', 'Audit assignment request');

        $this->actingAs($adviser)->put(route('admin.committee-requests.assignment.update', $request), [
            'assigned_to' => $reviewer->id,
        ])->assertRedirect();
        $assignmentEvent = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_ASSIGNED)
            ->firstOrFail();
        $this->assertSame($adviser->id, $assignmentEvent->user_id);
        $this->assertSame($reviewer->id, $assignmentEvent->meta['to_user_id']);
        $this->actingAs($adviser)->put(route('admin.committee-requests.assignment.update', $request), [
            'assigned_to' => $reviewer->id,
        ])->assertRedirect();
        $this->assertSame(1, $request->activities()->where('action', CommitteeRequestActivity::ACTION_ASSIGNED)->count());

        $request->update([
            'workflow_stage' => CommitteeRequest::STAGE_APPROVAL,
            'reviewed_by' => $reviewer->id,
            'approval_assignee_id' => $firstApprover->id,
            'approval_assignment_id' => $firstAssignment->id,
            'approval_position_snapshot' => 'Facilitating Officer',
            'approval_assigned_at' => now(),
        ]);
        $this->actingAs($adviser)->put(route('admin.committee-requests.approval-assignee.update', $request), [
            'approval_assignee_id' => $replacementApprover->id,
            'reason' => 'The original approver is unavailable.',
        ])->assertRedirect();

        $reassignmentEvent = $request->activities()
            ->where('action', CommitteeRequestActivity::ACTION_APPROVAL_REASSIGNED)
            ->firstOrFail();
        $this->assertSame($adviser->id, $reassignmentEvent->user_id);
        $this->assertSame($firstApprover->id, $reassignmentEvent->meta['from_user_id']);
        $this->assertSame($replacementApprover->id, $reassignmentEvent->meta['to_user_id']);
        $this->assertSame('The original approver is unavailable.', $reassignmentEvent->meta['reason']);
        $this->assertSame($replacementApprover->id, $request->fresh()->approval_assignee_id);
        $this->assertSame($replacementAssignment->id, $request->fresh()->approval_assignment_id);
        $this->assertSame(0, $request->activities()->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)->count());
    }
}
