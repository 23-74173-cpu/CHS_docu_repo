<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommitteeRequestsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_guests_are_redirected_to_login_with_the_request_destination(): void
    {
        $response = $this->get(route('member.committee-requests.create', 'cfim'));

        $response->assertRedirect(route('login'));
        $this->assertStringContainsString('/member/committee-requests/cfim/create', (string) session('url.intended'));
    }

    public function test_login_returns_a_member_to_the_intended_request_form(): void
    {
        $member = $this->member('chear');

        $this->get(route('member.committee-requests.create', 'cfim'))
            ->assertRedirect(route('login'));

        $login = $this->post('/login', [
            'email' => $member->email,
            'password' => 'member-pass-1',
        ]);
        $login->assertRedirect(route('member.committee-requests.create', 'cfim'));

        $this->withCookie(config('session.cookie'), $login->getCookie(config('session.cookie'))->getValue())
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertOk();
    }

    public function test_members_can_submit_to_another_committee(): void
    {
        $this->actingAs($this->member('chear'))
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertOk();
    }

    public function test_unassigned_members_are_denied_request_creation(): void
    {
        $member = User::create([
            'name' => 'Unassigned member',
            'email' => 'unassigned@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
        ]);

        $this->actingAs($member)
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertForbidden();
    }

    public function test_administrators_can_open_request_creation_with_full_access(): void
    {
        $this->actingAs($this->admin())
            ->get(route('member.committee-requests.create', 'cfim'))
            ->assertOk()
            ->assertSee('CFIM request', false);
    }

    public function test_authenticated_member_submission_is_persisted_and_idempotent(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim');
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
        ]);
        $this->assertDatabaseHas('committee_request_activities', [
            'action' => CommitteeRequest::ACTION_SUBMITTED,
            'user_id' => $member->id,
        ]);
    }

    public function test_cads_submission_requires_consent_and_keeps_secretariat_remarks_private(): void
    {
        $submitter = $this->member('cfim');
        $cadsMember = $this->member('cads', '-member');
        $secretariat = $this->member('cads', '-secretariat', 'Secretary General / Facilitating Officer');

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

        $this->actingAs($cadsMember)->put(route('member.committee-requests.remarks.update', $request), [
            'secretariat_remarks' => 'Not allowed',
        ])->assertForbidden();

        $this->actingAs($secretariat)->put(route('member.committee-requests.remarks.update', $request), [
            'secretariat_remarks' => 'Verified by Secretariat.',
        ])->assertRedirect();
        $this->assertSame('Verified by Secretariat.', $request->refresh()->secretariat_remarks);
    }

    public function test_only_the_target_committee_can_decide_an_operational_request(): void
    {
        $submitter = $this->member('cfim');
        $wrongCommittee = $this->member('chear', '-wrong');
        $target = $this->member('cads', '-target');

        $this->actingAs($submitter)->post(route('member.committee-requests.store', 'cads'), [
            'submission_key' => '8f3e4b2a-6750-49dc-9d7a-5d8af9e4d0a3',
            'document_type' => 'Memo',
            'document_link' => 'https://example.test/memo.pdf',
            'project_title' => 'Memo project',
            'position_category' => 'Student organization',
            'specified_position' => 'Officer',
            'finalization_status' => 'Draft',
            'consent' => '1',
        ])->assertRedirect();
        $request = CommitteeRequest::firstOrFail();

        $this->actingAs($wrongCommittee)->post(route('member.committee-requests.decide', $request), [
            'status' => 'approved',
        ])->assertForbidden();
        $this->actingAs($target)->post(route('member.committee-requests.decide', $request), [
            'status' => 'approved',
        ])->assertRedirect();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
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
            ->assertSee('CFIM activity funds', false)
            ->assertDontSee('CHEAR medical mission', false)
            ->assertDontSee('adminCrFiltersLabel', false);
    }
}
