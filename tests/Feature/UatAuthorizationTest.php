<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Database\Seeders\UatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UatAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UatTestSeeder::class);
    }

    public function test_uat_fixture_is_deterministic_and_isolated(): void
    {
        $this->assertSame(8, User::count());
        $this->assertSame(2, User::where('role', User::ROLE_ADMIN)->count());
        $this->assertSame(6, User::where('role', User::ROLE_MEMBER)->count());
        $this->assertSame(7, UserCommitteeAssignment::where('active', true)->count());
        $this->assertSame('chs_uim_test', config('database.connections.mysql.database'));
        $this->assertSame(1, Document::count());
        $this->assertSame(1, CommitteeRequest::count());
        $this->assertDatabaseMissing('users', ['email' => 'uat.real.member@g.batstate-u.edu.ph']);
    }

    public function test_each_fixture_can_authenticate_with_its_test_password(): void
    {
        $emails = [
            'uat.cfim.member@example.test',
            'uat.chear.member@example.test',
            'uat.cads.member@example.test',
            'uat.multi.committee@example.test',
            'uat.cads.secretariat@example.test',
            'uat.higher.executive@example.test',
            'uat.adviser@example.test',
            'uat.unassigned@example.test',
        ];

        foreach ($emails as $email) {
            $this->post('/login', ['email' => $email, 'password' => UatTestSeeder::PASSWORD])->assertRedirect();
            $this->assertAuthenticatedAs(User::where('email', $email)->firstOrFail());
            $this->post('/member/logout')->assertRedirect('/login');
        }
    }

    public function test_members_are_blocked_from_admin_routes_and_unassigned_users_fail_closed(): void
    {
        $member = User::where('email', 'uat.cfim.member@example.test')->firstOrFail();
        $unassigned = User::where('email', 'uat.unassigned@example.test')->firstOrFail();

        $this->actingAs($member)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($unassigned)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($unassigned)->get('/member/committee-requests')->assertForbidden();
        $this->actingAs($unassigned)->get('/member/documents')->assertOk()->assertDontSee('UAT CFIM Budget Document');
    }

    public function test_committee_scoping_and_multi_committee_switching_work(): void
    {
        $cfim = User::where('email', 'uat.cfim.member@example.test')->firstOrFail();
        $chear = User::where('email', 'uat.chear.member@example.test')->firstOrFail();
        $multi = User::where('email', 'uat.multi.committee@example.test')->firstOrFail();
        $document = Document::firstOrFail();

        $this->assertTrue(Document::visibleTo($cfim)->whereKey($document->id)->exists());
        $this->assertTrue(Document::visibleTo($chear)->whereKey($document->id)->exists());
        $this->assertSame(['cads', 'cfim', 'chear'], $multi->committeeKeys());
        $this->actingAs($multi)->post('/member/committee-context', ['committee_key' => 'chear'])->assertRedirect();
        $this->actingAs($multi)->post('/member/committee-context', ['committee_key' => 'cads'])->assertRedirect();
        $this->actingAs($cfim)->post('/member/committee-context', ['committee_key' => 'cads'])->assertForbidden();
    }

    public function test_cads_request_approval_and_secretariat_remarks_are_role_scoped(): void
    {
        $request = CommitteeRequest::firstOrFail();
        $cadsMember = User::where('email', 'uat.cads.member@example.test')->firstOrFail();
        $secretariat = User::where('email', 'uat.cads.secretariat@example.test')->firstOrFail();
        $cfim = User::where('email', 'uat.cfim.member@example.test')->firstOrFail();

        $this->actingAs($cfim)->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($cadsMember)->post(route('member.committee-requests.decide', $request), ['status' => 'approved'])->assertRedirect();
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);

        $request->update(['status' => CommitteeRequest::STATUS_PENDING]);
        $this->actingAs($cadsMember)->put(route('member.committee-requests.remarks.update', $request), ['secretariat_remarks' => 'No'])->assertForbidden();
        $this->actingAs($secretariat)->put(route('member.committee-requests.remarks.update', $request), ['secretariat_remarks' => 'Reviewed'])->assertRedirect();
        $this->assertSame('Reviewed', $request->refresh()->secretariat_remarks);
    }

    public function test_admin_fixtures_can_access_administration_and_cms(): void
    {
        foreach (['uat.higher.executive@example.test', 'uat.adviser@example.test'] as $email) {
            $admin = User::where('email', $email)->firstOrFail();
            $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
            $this->actingAs($admin)->get('/admin/members')->assertOk();
            $this->actingAs($admin)->get('/admin/content')->assertOk();
            $this->actingAs($admin)->get('/admin/documents')->assertOk();
            $this->actingAs($admin)->get('/admin/committee-requests')->assertOk();
        }
    }
}
