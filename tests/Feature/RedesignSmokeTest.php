<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedesignSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $committeeKeys): User
    {
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => null,
        ]);

        foreach ($committeeKeys as $committeeKey) {
            UserCommitteeAssignment::create([
                'user_id' => $member->id,
                'committee_key' => $committeeKey,
                'position' => 'Member',
                'active' => true,
            ]);
        }

        return $member;
    }

    /** @param array<int, string> $pages */
    private function assertPagesRender(User $user, array $pages): void
    {
        foreach ($pages as $page) {
            $response = $this->actingAs($user)->get($page);
            $this->assertSame(200, $response->getStatusCode(), $page.' should render for '.$user->role.'.');
        }
    }

    /** @param array<int, string> $pages */
    private function assertPagesForbidden(User $user, array $pages): void
    {
        foreach ($pages as $page) {
            $response = $this->actingAs($user)->get($page);
            $this->assertSame(403, $response->getStatusCode(), $page.' should remain forbidden for '.$user->role.'.');
        }
    }

    public function test_redesign_portal_pages_render_across_roles_and_operational_states(): void
    {
        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $legacyAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => null,
        ]);
        $president = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
        $vicePresident = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_VP_INTERNAL,
        ]);
        $memberOne = $this->member(['cfim']);
        $memberTwo = $this->member(['cfim', 'chear']);

        $analyticsTabs = ['overview', 'requests', 'documents', 'guest-cads', 'access'];
        $from = now()->subDays(29)->toDateString();
        $to = now()->toDateString();
        $analyticsPages = [
            '/admin/analytics',
            '/admin/analytics?from='.$from.'&to='.$to.'&committee=cfim',
        ];
        foreach ($analyticsTabs as $tab) {
            $analyticsPages[] = '/admin/analytics?tab='.$tab;
        }

        $zeroDashboard = $this->actingAs($adviser)->get('/admin/dashboard');
        $this->assertSame(200, $zeroDashboard->getStatusCode());
        $zeroAnalytics = $this->actingAs($adviser)->get('/admin/analytics');
        $this->assertSame(200, $zeroAnalytics->getStatusCode());

        $openRequest = CommitteeRequest::factory()->create([
            'committee_key' => 'cfim',
            'created_by' => $memberOne->id,
            'assigned_to' => $memberOne->id,
            'subject' => 'Redesign smoke open request',
            'status' => CommitteeRequest::STATUS_PENDING,
            'due_at' => now()->addDay(),
            'created_at' => now()->subDay(),
        ]);
        $completedRequest = CommitteeRequest::factory()->create([
            'committee_key' => 'chear',
            'created_by' => $memberTwo->id,
            'subject' => 'Redesign smoke completed request',
            'status' => CommitteeRequest::STATUS_APPROVED,
            'decided_at' => now()->subHours(3),
            'completed_at' => now()->subHours(2),
            'created_at' => now()->subDay(),
        ]);
        Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $memberOne->id,
            'title' => 'Redesign smoke document',
            'original_name' => 'redesign-smoke.pdf',
            'stored_path' => 'redesign-smoke.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1,
            'hash' => str_repeat('e', 64),
            'status' => 'approved',
        ]);
        DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST,
            'type' => DocumentRequest::TYPE_DOCUMENT_ACCESS,
            'created_by' => $memberOne->id,
            'from_committee_key' => 'cfim',
            'to_committee_key' => 'chear',
            'subject' => 'Redesign smoke access request',
            'purpose' => 'Smoke coverage',
            'status' => DocumentRequest::STATUS_APPROVED,
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'requester_name' => 'Redesign Smoke Guest',
            'requester_email' => 'redesign-smoke@example.test',
            'submitted_at' => now()->subDay(),
        ]);

        $openDashboard = $this->actingAs($adviser)->get('/admin/dashboard');
        $this->assertSame(200, $openDashboard->getStatusCode());
        $openAnalytics = $this->actingAs($adviser)->get('/admin/analytics?tab=requests');
        $this->assertSame(200, $openAnalytics->getStatusCode());

        $openRequest->update([
            'status' => CommitteeRequest::STATUS_APPROVED,
            'decided_at' => now()->subHours(3),
            'completed_at' => now()->subHours(2),
            'created_at' => now()->subDays(400),
        ]);
        $completedRequest->update(['created_at' => now()->subDays(400)]);

        $emptyWorkloadDashboard = $this->actingAs($adviser)->get('/admin/dashboard');
        $this->assertSame(200, $emptyWorkloadDashboard->getStatusCode());
        $emptyWorkloadAnalytics = $this->actingAs($adviser)->get('/admin/analytics?tab=requests');
        $this->assertSame(200, $emptyWorkloadAnalytics->getStatusCode());

        $privilegedAdminPages = array_merge($analyticsPages, [
            '/admin/dashboard',
            '/admin/documents',
            '/admin/requests',
            '/admin/committee-requests',
            '/member/guest-requests',
            '/member/committee-requests',
            '/member/committee-requests/cfim/create',
            '/admin/members',
            '/admin/council-roster',
            '/admin/administrators',
            '/admin/content',
            '/admin/committees',
            '/admin/committees/cfim',
            '/admin/preview',
        ]);
        foreach (['hero', 'nav', 'leadership', 'branding', 'review'] as $editorTab) {
            $privilegedAdminPages[] = '/admin/content?tab='.$editorTab;
        }

        $this->assertPagesRender($adviser, array_merge($privilegedAdminPages, ['/admin/committee-workflow-authorities']));
        $this->assertPagesRender($legacyAdmin, $privilegedAdminPages);
        foreach ([$adviser, $legacyAdmin] as $admin) {
            $this->actingAs($admin)->get('/admin/members/create')
                ->assertRedirect(route('admin.members', ['modal' => 'memberModal']));
            $this->actingAs($admin)->get('/admin/members/'.$memberOne->id.'/edit')
                ->assertRedirect(route('admin.members', ['modal' => 'memberModal', 'edit' => $memberOne->id]));
        }
        $this->assertPagesRender($president, array_merge($analyticsPages, [
            '/admin/dashboard',
            '/admin/requests',
            '/admin/committee-requests',
            '/member/guest-requests',
            '/member/committee-requests',
            '/member/committee-requests/cfim/create',
        ]));
        $this->assertPagesRender($vicePresident, array_merge($analyticsPages, [
            '/admin/dashboard',
            '/admin/requests',
            '/admin/committee-requests',
            '/member/guest-requests',
            '/member/committee-requests',
            '/member/committee-requests/cfim/create',
        ]));

        $memberPages = [
            '/member/dashboard',
            '/member/tasks',
            '/member/search?q=redesign',
            '/member/documents',
            '/member/requests',
            '/member/committee-requests',
            '/member/committee-requests/cfim/create',
            '/member/guest-requests',
            '/member/profile',
        ];
        $this->assertPagesRender($memberOne, $memberPages);
        $this->assertPagesRender($memberTwo, $memberPages);

        $this->assertPagesForbidden($president, [
            '/admin/documents', '/admin/members', '/admin/content', '/admin/committees',
            '/admin/committees/cfim', '/admin/preview', '/admin/council-roster',
            '/admin/administrators', '/admin/committee-workflow-authorities',
        ]);
        $this->assertPagesForbidden($vicePresident, [
            '/admin/documents', '/admin/members', '/admin/content', '/admin/committees',
            '/admin/committees/cfim', '/admin/preview', '/admin/council-roster',
            '/admin/administrators', '/admin/committee-workflow-authorities',
        ]);
        $memberForbiddenPages = [
            '/admin/dashboard', '/admin/analytics', '/admin/documents', '/admin/requests',
            '/admin/committee-requests', '/admin/members', '/admin/content', '/admin/council-roster',
            '/admin/administrators', '/admin/committees', '/admin/committee-workflow-authorities',
        ];
        $this->assertPagesForbidden($memberOne, $memberForbiddenPages);
        $this->assertPagesForbidden($memberTwo, $memberForbiddenPages);
        $adminForbiddenMemberPages = [
            '/member/dashboard', '/member/tasks', '/member/search', '/member/documents',
            '/member/requests', '/member/profile',
        ];
        $this->assertPagesForbidden($adviser, $adminForbiddenMemberPages);
        $this->assertPagesForbidden($legacyAdmin, $adminForbiddenMemberPages);
        $this->assertPagesForbidden($president, $adminForbiddenMemberPages);
        $this->assertPagesForbidden($vicePresident, $adminForbiddenMemberPages);
    }

    public function test_public_page_is_accessible_but_legacy_request_entry_requires_login(): void
    {
        $this->get('/')->assertOk();
        $target = route('member.committee-requests.create', 'cfim');
        $this->get('/request/cfim')->assertRedirect($target);
        $this->get($target)->assertRedirect(route('login'));
        $this->assertSame($target, session('url.intended'));
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/member/dashboard')->assertRedirect('/login');
    }
}
