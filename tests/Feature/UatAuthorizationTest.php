<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Database\Seeders\UatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UatAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->useStoragePath(getenv('UIM_QA_UAT_STORAGE_PATH') ?: base_path('storage/uat'));
        config([
            'uat.password' => Str::random(48),
            'filesystems.disks.documents.driver' => 'local',
            'filesystems.disks.documents.root' => storage_path('app/private/documents'),
        ]);
        Storage::forgetDisk('documents');
        $this->seed(UatTestSeeder::class);
    }

    public function test_uat_fixture_is_deterministic_and_isolated(): void
    {
        $this->assertSame(10, User::count());
        $this->assertSame(4, User::where('role', User::ROLE_ADMIN)->count());
        $this->assertSame(6, User::where('role', User::ROLE_MEMBER)->count());
        $this->assertSame(7, UserCommitteeAssignment::where('active', true)->count());
        $this->assertSame(
            (string) (env('UIM_QA_PHPUNIT_DB') ?: 'chs_uim_test'),
            config('database.connections.mysql.database')
        );
        $this->assertSame(1, Document::count());
        $this->assertSame(3, CommitteeRequest::count());
        Storage::disk('documents')->assertExists(Document::firstOrFail()->stored_path);
        $this->assertDatabaseMissing('users', ['email' => 'uat.real.member@g.batstate-u.edu.ph']);
    }

    public function test_each_executive_has_only_its_assigned_fixture_and_a_notification_after_reseeding(): void
    {
        $this->seed(UatTestSeeder::class);

        foreach (['uat.higher.executive@example.test', 'uat.vp.internal@example.test', 'uat.vp.external@example.test'] as $email) {
            $executive = User::where('email', $email)->firstOrFail();
            $request = CommitteeRequest::visibleTo($executive)->sole();
            $this->assertSame($executive->id, $request->assigned_to);
            $this->assertSame(1, $executive->notifications()->count());
            $this->assertSame($request->id, $executive->notifications()->firstOrFail()->data['committee_request_id']);
            $this->actingAs($executive)->get('/admin/committee-requests')->assertOk()->assertSee($request->subject);
        }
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
            'uat.vp.internal@example.test',
            'uat.vp.external@example.test',
            'uat.adviser@example.test',
            'uat.unassigned@example.test',
        ];

        foreach ($emails as $email) {
            $this->post('/login', ['email' => $email, 'password' => config('uat.password')])->assertRedirect();
            $this->assertAuthenticatedAs(User::where('email', $email)->firstOrFail());
            $this->post('/member/logout')->assertRedirect(route('home'));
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
        $adviser = User::where('email', 'uat.adviser@example.test')->firstOrFail();
        foreach (['/admin/dashboard', '/admin/members', '/admin/content', '/admin/documents', '/admin/committee-requests'] as $path) {
            $this->actingAs($adviser)->get($path)->assertOk();
        }

        $executive = User::where('email', 'uat.higher.executive@example.test')->firstOrFail();
        $this->actingAs($executive)->get('/admin/dashboard')->assertOk();
        $this->actingAs($executive)->get('/admin/committee-requests')->assertOk();
        $this->actingAs($executive)->get('/admin/members')->assertForbidden();
        $this->actingAs($executive)->get('/admin/content')->assertForbidden();
        $this->actingAs($executive)->get('/admin/documents')->assertForbidden();

        foreach (['uat.vp.internal@example.test', 'uat.vp.external@example.test'] as $email) {
            $vicePresident = User::where('email', $email)->firstOrFail();
            $this->actingAs($vicePresident)->get('/admin/dashboard')->assertOk();
            $this->actingAs($vicePresident)->get('/admin/members')->assertForbidden();
            $this->actingAs($vicePresident)->get('/admin/content')->assertForbidden();
            $this->actingAs($vicePresident)->get('/admin/documents')->assertForbidden();
        }

        $president = User::where('email', 'uat.higher.executive@example.test')->firstOrFail();
        $vpInternal = User::where('email', 'uat.vp.internal@example.test')->firstOrFail();
        $document = Document::firstOrFail();
        $this->assertTrue(Document::visibleTo($president)->whereKey($document->id)->exists());
        $this->assertFalse(Document::visibleTo($vpInternal)->whereKey($document->id)->exists());
        $this->actingAs($president)->get('/admin/dashboard')->assertOk()->assertSee($document->title)->assertSee(route('admin.documents.download', $document));
        $this->actingAs($vpInternal)->get('/admin/dashboard')->assertOk()->assertDontSee($document->title);
        $this->actingAs($president)->get(route('admin.documents.download', $document))->assertOk()->assertDownload('uat-cfim-budget.txt');
    }
}
