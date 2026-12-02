<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeRegistry;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\UimContent;
use Database\Seeders\DemoCommitteeSeeder;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class AllCommitteeActivationTest extends TestCase
{
    use ProtectedActionFixtures;

    /** @return array<int, array{0: string}> */
    public static function committeeKeys(): array
    {
        return array_map(fn (string $key): array => [$key], [
            'cfim',
            'chear',
            'cads',
            'demo-cams',
            'demo-caress',
            'demo-cast',
            'demo-ccape',
            'demo-cdrrm',
            'demo-core',
            'demo-csdg',
        ]);
    }

    public function test_registry_defines_all_ten_committees_with_fail_closed_entries(): void
    {
        $keys = CommitteeRegistry::keys();

        $this->assertCount(10, $keys);
        $this->assertSame(['cfim', 'chear', 'cads'], array_slice($keys, 0, 3));
        $this->assertSame([
            'demo-cams' => 'directory-01',
            'demo-caress' => 'directory-02',
            'demo-cast' => 'directory-03',
            'demo-ccape' => 'directory-04',
            'demo-cdrrm' => 'directory-05',
            'demo-core' => 'directory-06',
            'demo-csdg' => 'directory-07',
        ], collect($keys)->filter(fn (string $key): bool => CommitteeRegistry::isDemo($key))
            ->mapWithKeys(fn (string $key): array => [$key => CommitteeRegistry::directoryId($key)])
            ->all());

        foreach ($keys as $key) {
            $this->assertContains(CommitteeRegistry::kind($key), CommitteeRegistry::KINDS);
            $this->assertTrue(CommitteeRegistry::submissionEnabled($key));
            $this->assertNotSame('', CommitteeRegistry::abbr($key));
        }

        $this->assertFalse(CommitteeRegistry::isKnown('directory-01'));
        $this->assertFalse(CommitteeRegistry::isKnown('demo-unknown'));

        config(['committees.allow_demo' => false]);
        $this->assertSame(['cfim', 'chear', 'cads'], CommitteeRegistry::keys());
        $this->assertFalse(UimContent::isKnownCommitteeKey('demo-cams'));

        config([
            'committees.allow_demo' => true,
            'committees.demo.bad-entry' => ['abbr' => '', 'name' => '', 'kind' => 'nope', 'demo' => true],
            'committees.operational.cfim.enabled' => false,
        ]);
        $this->assertFalse(CommitteeRegistry::isKnown('bad-entry'));
        $this->assertFalse(CommitteeRegistry::isKnown('cfim'));
    }

    #[DataProvider('committeeKeys')]
    public function test_each_operational_committee_completes_the_full_workflow(string $key): void
    {
        $submitter = $this->member($key, '-submitter', 'Member');
        $projectHead = $this->member($key, '-project-head', 'Project Head');
        $reviewer = $this->member($key, '-reviewer', 'Member');
        $unassignedReviewer = $this->member($key, '-unassigned-reviewer', 'Member');
        $approver = $this->member($key, '-approver', 'Facilitating Officer');
        $this->configureAuthorities($key, [$projectHead], [$approver]);

        $outsiderKey = collect(CommitteeRegistry::keys())->first(fn (string $candidate): bool => $candidate !== $key);
        $outsider = $this->member((string) $outsiderKey, '-outsider', 'Member');

        $request = $this->submit($submitter, $key);

        $this->assertSame($key, $request->committee_key);
        $this->assertSame(CommitteeRegistry::kind($key), $request->kind);
        $this->assertSame(CommitteeRequest::STAGE_DRAFT, $request->workflow_stage);

        $this->actingAs($outsider)
            ->get(route('member.committee-requests'))
            ->assertOk()
            ->assertSee('0 submissions')
            ->assertDontSee($request->reference(), false);
        $this->actingAs($outsider)
            ->get(route('member.committee-requests', ['q' => $request->subject]))
            ->assertOk()
            ->assertSee('0 submissions')
            ->assertDontSee($request->reference(), false);
        $this->actingAs($outsider)
            ->get(route('member.committee-requests.attachment', $request))
            ->assertNotFound();

        $this->actingAs($unassignedReviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
            ])
            ->assertForbidden();

        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.submit', $request), [
                'assigned_reviewer_id' => $reviewer->id,
            ])
            ->assertRedirect();
        $this->assertSame(CommitteeRequest::STAGE_COMMITTEE_REVIEW, $request->fresh()->workflow_stage);
        $this->assertSame($reviewer->id, $request->fresh()->assigned_to);

        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.review.complete', $request), [
                'approval_assignee_id' => $approver->id,
                'review_note' => 'Demo review complete.',
            ])
            ->assertRedirect();
        $this->assertSame(CommitteeRequest::STAGE_APPROVAL, $request->fresh()->workflow_stage);
        $this->assertSame($approver->id, $request->fresh()->approval_assignee_id);

        $this->actingAs($approver)
            ->post(route('member.committee-requests.decide', $request), [
                'status' => CommitteeRequest::STATUS_APPROVED,
                'response_note' => 'Demo approval recorded.',
            ])
            ->assertRedirect();

        $fresh = $request->fresh();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $fresh->status);
        $this->assertSame($approver->id, $fresh->decided_by);
        $this->assertNotNull($fresh->decided_at);

        $this->actingAs($submitter)
            ->get(route('member.committee-requests'))
            ->assertOk()
            ->assertSee(e($request->subject), false)
            ->assertSee('Approved', false);

        $this->assertSame(0, $outsider->notifications()->count());
        $this->assertGreaterThan(0, $submitter->notifications()->count());
    }

    public function test_unknown_disabled_and_unconfigured_committees_fail_closed(): void
    {
        $member = $this->member('cfim', '-closed', 'Member');

        $this->actingAs($member)
            ->get(route('member.committee-requests.create', 'demo-unknown'))
            ->assertNotFound();
        $this->actingAs($member)
            ->post(route('member.committee-requests.store', 'demo-unknown'), $this->payload('tracking'))
            ->assertForbidden();

        config(['committees.allow_demo' => false]);
        $this->actingAs($member)
            ->get(route('member.committee-requests.create', 'demo-cams'))
            ->assertNotFound();
        $this->actingAs($member)
            ->post(route('member.committee-requests.store', 'demo-cams'), $this->payload('tracking'))
            ->assertForbidden();

        config(['committees.operational.cfim.submission_enabled' => false]);
        $this->actingAs($member)
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertNotFound();
        $this->actingAs($member)
            ->post(route('member.committee-requests.store', 'cfim'), $this->payload('funds'))
            ->assertForbidden();

        config(['committees.allow_demo' => true]);
        $unconfigured = $this->member('demo-cams', '-unconfigured', 'Member');
        $this->actingAs($unconfigured)
            ->post(route('member.committee-requests.store', 'demo-cams'), $this->payload('tracking'))
            ->assertSessionHasErrors('committee');

        $this->assertDatabaseCount('committee_requests', 0);
    }

    public function test_authority_configuration_accepts_demo_keys_and_rejects_unknown_or_ineligible_selections(): void
    {
        $adviser = $this->adviser();
        $reviewer = $this->member('demo-cams', '-reviewer', 'Project Head');
        $approver = $this->member('demo-cams', '-approver', 'Facilitating Officer');

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'admin-pass-1',
                'committee_key' => 'demo-unknown',
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ])
            ->assertSessionHasErrors('committee_key');

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'admin-pass-1',
                'committee_key' => 'demo-cams',
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(CommitteeWorkflowAuthorities::hasConfiguredAuthorities('demo-cams'));
        $this->assertDatabaseHas('committee_workflow_authorities', [
            'committee_key' => 'demo-cams',
            'stage' => CommitteeWorkflowAuthority::STAGE_REVIEW,
            'user_id' => $reviewer->id,
            'active' => true,
        ]);
        $this->assertDatabaseHas('committee_workflow_authority_events', [
            'committee_key' => 'demo-cams',
            'action' => 'activated',
            'target_user_id' => $reviewer->id,
        ]);

        $outsider = $this->member('cfim', '-ineligible', 'Project Head');
        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'admin-pass-1',
                'committee_key' => 'demo-cams',
                'reviewer_ids' => [$outsider->id],
                'approver_ids' => [$approver->id],
            ])
            ->assertSessionHasErrors('reviewer_ids.0');
    }

    public function test_submitter_reviewer_and_approver_are_separated(): void
    {
        $key = 'demo-cast';
        $creator = $this->member($key, '-creator', 'Member');
        $this->assign($creator, $key, 'Project Head');
        $reviewer = $this->member($key, '-reviewer', 'Project Head');
        $this->assign($reviewer, $key, 'Facilitating Officer');
        $approver = $this->member($key, '-approver', 'Facilitating Officer');
        $this->configureAuthorities($key, [$creator, $reviewer], [$reviewer, $approver]);

        $request = $this->submit($creator, $key);
        // Approved flow: Project Head submits -> assigned Committee Member reviews -> FO decides.
        $committeeMember = $this->member($key, '-committee-member', 'Member');

        // The creator cannot be its own Committee Member reviewer.
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $creator->id])
            ->assertStatus(422);
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $committeeMember->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        // Neither the creator nor the submitting Project Head can complete the review.
        foreach ([$creator, $reviewer] as $actor) {
            $this->actingAs($actor)
                ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $approver->id])
                ->assertForbidden();
        }
        // The decision cannot be handed to the creator or the Project Head submitter.
        foreach ([$creator, $reviewer] as $assignee) {
            $this->actingAs($committeeMember)
                ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $assignee->id])
                ->assertStatus(422);
        }
        $this->actingAs($committeeMember)
            ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $approver->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($creator)
            ->post(route('member.committee-requests.decide', $request), ['status' => CommitteeRequest::STATUS_APPROVED])
            ->assertForbidden();

        $this->actingAs($approver)
            ->post(route('member.committee-requests.decide', $request), ['status' => CommitteeRequest::STATUS_APPROVED])
            ->assertRedirect();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->fresh()->status);
    }

    public function test_authority_revocation_and_reassignment_mid_flow_are_denied_audited_and_recoverable(): void
    {
        $key = 'demo-caress';
        $adviser = $this->adviser();
        $submitter = $this->member($key, '-submitter', 'Member');
        $firstReviewer = $this->member($key, '-reviewer-one', 'Project Head');
        $secondReviewer = $this->member($key, '-reviewer-two', 'Project Head');
        $firstApprover = $this->member($key, '-approver-one', 'Facilitating Officer');
        $secondApprover = $this->member($key, '-approver-two', 'Facilitating Officer');

        $this->signInBound($adviser)->put(route('admin.committee-workflow-authorities.update'), [
            'actor_password' => 'admin-pass-1',
            'committee_key' => $key,
            'reviewer_ids' => [$firstReviewer->id],
            'approver_ids' => [$firstApprover->id],
        ])->assertRedirect();

        $request = $this->submit($submitter, $key);
        $committeeMember = $this->member($key, '-committee-member', 'Member');
        $replacementMember = $this->member($key, '-replacement-member', 'Member');
        $this->actingAs($firstReviewer)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $committeeMember->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->signInBound($adviser)->put(route('admin.committee-workflow-authorities.update'), [
            'actor_password' => 'admin-pass-1',
            'committee_key' => $key,
            'reviewer_ids' => [$secondReviewer->id],
            'approver_ids' => [$secondApprover->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('committee_workflow_authority_events', [
            'committee_key' => $key,
            'action' => 'deactivated',
            'target_user_id' => $firstReviewer->id,
        ]);
        $this->assertDatabaseHas('committee_workflow_authority_events', [
            'committee_key' => $key,
            'action' => 'activated',
            'target_user_id' => $secondReviewer->id,
        ]);

        // The deactivated Project Head can no longer submit new work.
        $next = $this->submit($submitter, $key);
        $this->actingAs($firstReviewer)
            ->post(route('member.committee-requests.submit', $next), ['assigned_reviewer_id' => $committeeMember->id])
            ->assertForbidden();

        // Reassigning the Committee Member review removes the original reviewer's ability to act.
        $this->signInBound($adviser)->put(route('admin.committee-requests.assignment.update', $request), [
            'assigned_to' => $replacementMember->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($replacementMember->id, $request->fresh()->assigned_to, 'the Adviser reassigned the Committee Member review');
        $this->actingAs($committeeMember)
            ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $secondApprover->id])
            ->assertForbidden();
        // The hand-off may only go to a currently configured Facilitating Officer.
        $this->actingAs($replacementMember)
            ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $firstApprover->id])
            ->assertStatus(422);
        $this->actingAs($replacementMember)
            ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $secondApprover->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($firstApprover)
            ->post(route('member.committee-requests.decide', $request), ['status' => CommitteeRequest::STATUS_APPROVED])
            ->assertForbidden();

        $this->actingAs($secondApprover)
            ->post(route('member.committee-requests.decide', $request), ['status' => CommitteeRequest::STATUS_APPROVED])
            ->assertRedirect();

        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->fresh()->status);
        $this->assertSame($secondApprover->id, $request->fresh()->decided_by);
    }

    public function test_expired_assignments_and_revoked_authorities_fail_closed(): void
    {
        $key = 'demo-core';
        $submitter = $this->member($key, '-submitter', 'Member');
        $reviewer = $this->member($key, '-reviewer', 'Project Head', now()->addDay());
        $approver = $this->member($key, '-approver', 'Facilitating Officer', now()->addDay());
        $this->configureAuthorities($key, [$reviewer], [$approver]);

        $request = $this->submit($submitter, $key);
        $committeeMember = $this->member($key, '-committee-member', 'Member');

        // An expired Project Head assignment hides the request (concealed 404) until renewed.
        $this->expire($reviewer, $key);
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $committeeMember->id])
            ->assertNotFound();

        $this->extend($reviewer, $key);
        $this->actingAs($reviewer)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $committeeMember->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        // An expired Facilitating Officer cannot receive the hand-off until renewed.
        $this->expire($approver, $key);
        $this->actingAs($committeeMember)
            ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $approver->id])
            ->assertStatus(422);

        $this->extend($approver, $key);
        $this->actingAs($committeeMember)
            ->post(route('member.committee-requests.review.complete', $request), ['approval_assignee_id' => $approver->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        $expiredOnly = $this->member($key, '-expired', 'Member', now()->subDay());
        $this->assertSame([], $expiredOnly->committeeKeys());
        $this->actingAs($expiredOnly)
            ->get(route('member.committee-requests.create', $key))
            ->assertForbidden();
    }

    public function test_attachment_object_ids_are_not_visible_to_other_committees(): void
    {
        Storage::fake('documents');

        $key = 'demo-cdrrm';
        $submitter = $this->member($key, '-attach-submitter', 'Member');
        $reviewer = $this->member($key, '-attach-reviewer', 'Project Head');
        $approver = $this->member($key, '-attach-approver', 'Facilitating Officer');
        $this->configureAuthorities($key, [$reviewer], [$approver]);

        $payload = $this->payload('tracking');
        $payload['attachment'] = UploadedFile::fake()->createWithContent('demo-attachment.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', $key), $payload)
            ->assertRedirect(route('member.committee-requests'))
            ->assertSessionHasNoErrors();

        $request = CommitteeRequest::query()->where('submission_key', $payload['submission_key'])->firstOrFail();
        $this->assertCount(1, $request->supportingAttachments());

        $this->actingAs($submitter)
            ->get(route('member.committee-requests.attachments.show', [$request, 0]))
            ->assertOk();

        $outsider = $this->member('cfim', '-attach-outsider', 'Member');
        $this->actingAs($outsider)
            ->get(route('member.committee-requests.attachments.show', [$request, 0]))
            ->assertNotFound();
    }

    public function test_multi_committee_member_can_switch_context_and_submit_to_each_assignment(): void
    {
        $member = $this->member('demo-cams', '-multi', 'Member');
        $this->assign($member, 'demo-cast', 'Member');

        $this->assertSame(['demo-cams', 'demo-cast'], $member->committeeKeys());

        $this->actingAs($member)
            ->get(route('member.committee-requests'))
            ->assertOk()
            ->assertSee(route('member.committee-requests.create', 'demo-cams'), false)
            ->assertSee(route('member.committee-requests.create', 'demo-cast'), false);

        $this->actingAs($member)
            ->post(route('member.committee-context.update'), ['committee_key' => 'demo-cast'])
            ->assertRedirect();
        $this->assertSame('demo-cast', session('active_committee_key'));

        $this->actingAs($member)
            ->get(route('member.committee-requests.create', 'demo-cast'))
            ->assertOk()
            ->assertSee('DEMO / UNVERIFIED', false);

        $this->actingAs($member)
            ->post(route('member.committee-context.update'), ['committee_key' => 'cfim'])
            ->assertForbidden();
    }

    public function test_admin_readiness_indicator_covers_all_ten_committees(): void
    {
        $adviser = $this->adviser();
        $this->member('cfim', '-roster', 'Member');

        $this->actingAs($adviser)
            ->get(route('admin.committee-workflow-authorities'))
            ->assertOk()
            ->assertSee('CFIM')
            ->assertSee('Demo / Unverified Committee Slot 04 (CAMS)')
            ->assertSee('Demo / Unverified Committee Slot 10 (CSDG)')
            ->assertSee('DEMO / UNVERIFIED')
            ->assertSee('Public directory mapping')
            ->assertSee('directory-07')
            ->assertSee('Accepting submissions')
            ->assertSee('name="committee_key" value="demo-cams"', false);

        $demoMember = $this->member('demo-cams', '-dashboard', 'Member');
        $this->actingAs($demoMember)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('href="'.url('/#committee-demo-cams').'"', false)
            ->assertDontSee('Waiting for committee assignment');
    }

    public function test_workflow_routes_keep_csrf_protection(): void
    {
        $this->assertContains(
            PreventRequestForgery::class,
            app(Kernel::class)->getMiddlewareGroups()['web'],
        );
    }

    public function test_demo_seeder_is_guarded_deterministic_and_idempotent(): void
    {
        config(['uat.password' => str_repeat('x', 48)]);

        $this->seed(DemoCommitteeSeeder::class);
        $this->seed(DemoCommitteeSeeder::class);

        $this->assertSame(33, User::count());
        $this->assertSame(32, UserCommitteeAssignment::count());
        $this->assertSame(20, CommitteeWorkflowAuthority::count());

        foreach (CommitteeRegistry::keys() as $key) {
            $this->assertTrue(CommitteeWorkflowAuthorities::hasConfiguredAuthorities($key), "missing authorities for {$key}");

            $reviewerIds = CommitteeWorkflowAuthority::query()
                ->where('committee_key', $key)
                ->where('stage', CommitteeWorkflowAuthority::STAGE_REVIEW)
                ->where('active', true)
                ->pluck('user_id')->all();
            $approverIds = CommitteeWorkflowAuthority::query()
                ->where('committee_key', $key)
                ->where('stage', CommitteeWorkflowAuthority::STAGE_APPROVAL)
                ->where('active', true)
                ->pluck('user_id')->all();

            $this->assertCount(1, $reviewerIds);
            $this->assertCount(1, $approverIds);
            $this->assertNotSame($reviewerIds, $approverIds);
        }

        $this->assertCount(2, User::where('email', 'demo.multi.committee@example.test')->firstOrFail()->committeeKeys());
        $this->assertSame([], User::where('email', 'demo.unassigned@example.test')->firstOrFail()->committeeKeys());
        $this->assertSame(0, User::query()->where('email', 'like', 'demo.%')->where('name', 'not like', 'Demo %')->count());
    }

    public function test_demo_seeder_refuses_to_run_when_demo_committees_are_disabled(): void
    {
        config(['uat.password' => str_repeat('x', 48), 'committees.allow_demo' => false]);

        $this->expectException(\LogicException::class);
        $this->seed(DemoCommitteeSeeder::class);
    }

    private function adviser(): User
    {
        return User::firstOrCreate(
            ['email' => 'activation.adviser@example.test'],
            [
                'name' => 'Activation Adviser',
                'password' => 'admin-pass-1',
                'role' => User::ROLE_ADMIN,
                'admin_role' => User::ADMIN_ROLE_ADVISER,
            ],
        );
    }

    private function member(string $committee, string $suffix, string $position, ?Carbon $expiresAt = null): User
    {
        $emailKey = str_replace('-', '.', $committee);
        $user = User::create([
            'name' => 'Activation '.$committee.$suffix,
            'email' => 'activation.'.$emailKey.$suffix.'@example.test',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
        ]);

        $this->assign($user, $committee, $position, $expiresAt);

        return $user;
    }

    private function assign(User $user, string $committee, string $position, ?Carbon $expiresAt = null): UserCommitteeAssignment
    {
        return UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => $committee,
            'position' => $position,
            'active' => true,
            'expires_at' => $expiresAt,
        ]);
    }

    /** @param array<int, User> $reviewers @param array<int, User> $approvers */
    private function configureAuthorities(string $committee, array $reviewers, array $approvers): void
    {
        $this->signInBound($this->adviser())
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'admin-pass-1',
                'committee_key' => $committee,
                'reviewer_ids' => array_map(fn (User $user): int => $user->id, $reviewers),
                'approver_ids' => array_map(fn (User $user): int => $user->id, $approvers),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    private function submit(User $submitter, string $key): CommitteeRequest
    {
        $payload = $this->payload((string) CommitteeRegistry::kind($key));

        $this->actingAs($submitter)
            ->post(route('member.committee-requests.store', $key), $payload)
            ->assertRedirect(route('member.committee-requests'))
            ->assertSessionHasNoErrors();

        return CommitteeRequest::query()->where('submission_key', $payload['submission_key'])->firstOrFail();
    }

    /** @return array<string, string> */
    private function payload(string $kind): array
    {
        $base = [
            'submission_key' => (string) Str::uuid(),
            'kind' => $kind,
            'consent' => '1',
        ];

        return $base + match ($kind) {
            CommitteeRequest::KIND_FUNDS => [
                'org' => 'Demo Organization',
                'request_type' => 'Fund request',
                'amount' => '1000',
                'description' => 'Demo fund request details.',
            ],
            CommitteeRequest::KIND_ASSISTANCE => [
                'org' => 'Demo Organization',
                'assistance_type' => 'Demo assistance',
                'event_date' => '2026-11-01',
                'details' => 'Demo assistance details.',
            ],
            default => [
                'document_type' => 'Demo document',
                'document_link' => 'https://example.test/demo-document',
                'project_title' => 'Demo project',
                'position_category' => 'Demo position',
                'specified_position' => 'Demo officer',
                'finalization_status' => 'Finalized',
            ],
        };
    }

    private function expire(User $user, string $committee): void
    {
        $user->committeeAssignments()->where('committee_key', $committee)->update([
            'expires_at' => now()->subMinute(),
        ]);
    }

    private function extend(User $user, string $committee): void
    {
        $user->committeeAssignments()->where('committee_key', $committee)->update([
            'expires_at' => now()->addDay(),
        ]);
    }
}
