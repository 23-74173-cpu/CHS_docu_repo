<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, ?string $committee): User
    {
        $user = new User;
        $user->name = $name;
        $user->email = strtolower(str_replace(' ', '.', $name)).'@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->save();

        return $user;
    }

    private function pdfUpload(string $name = 'report.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'dashtest').'.pdf';
        file_put_contents($path, "%PDF-1.4\n%test\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function uploadAs(User $user, string $title): Document
    {
        $this->actingAs($user)->post('/member/documents', [
            'title' => $title,
            'file' => $this->pdfUpload(),
        ])->assertRedirect();

        return Document::where('title', $title)->firstOrFail();
    }

    public function test_unassigned_dashboard_shows_one_banner_and_hides_document_cards(): void
    {
        $member = $this->member('Lonely Member', null);

        $response = $this->actingAs($member)->get('/member/dashboard')->assertOk();

        $response->assertSee('Waiting for committee assignment', false)
            ->assertSee('waiting for an administrator')
            ->assertSee('Documents unlock after that.', false)
            ->assertDontSee('Recent documents', false)
            ->assertDontSee('Shared with us', false);

        // Exactly one banner.
        $this->assertSame(1, substr_count($response->getContent(), '<div class="notice-banner"'));
    }

    public function test_assigned_dashboard_shows_scoped_stats_and_no_foreign_data(): void
    {
        Storage::fake('documents');
        $mine = $this->member('Dana Member', 'cfim');
        $other = $this->member('Eli Member', 'chear');

        $this->uploadAs($mine, 'Own Budget');
        $this->uploadAs($other, 'Foreign Secrets');

        $response = $this->actingAs($mine)->get('/member/dashboard')->assertOk();

        // Stats scoped to my committee.
        $response->assertSee('Own Budget', false)
            ->assertDontSee('Foreign Secrets', false)
            ->assertSee('Committee documents', false)
            ->assertSee('My uploads', false);

        // Counts: 1 owned, 0 shared, 1 mine.
        $content = $response->getContent();
        $this->assertStringContainsString('<strong class="stat-card-number">1</strong>', $content);
        $this->assertStringContainsString('<strong class="stat-card-number">0</strong>', $content);

        // Roster has no emails; profile card keeps identity.
        $response->assertSee('Dana Member', false);
    }

    public function test_shared_documents_appear_with_sender(): void
    {
        Storage::fake('documents');
        $owner = $this->member('Dana Member', 'cfim');
        $recipient = $this->member('Eli Member', 'chear');

        $doc = $this->uploadAs($owner, 'Shared Budget');
        // Only approved documents may be shared (workflow rule).
        $doc->update(['status' => 'approved']);
        $admin = new User;
        $admin->name = 'Ari Admin';
        $admin->email = 'ari@g.batstate-u.edu.ph';
        $admin->password = 'admin-pass-1';
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", ['committees' => ['chear']]);

        $this->actingAs($recipient)->get('/member/dashboard')->assertOk()
            ->assertSee('Shared Budget', false)
            ->assertSee('cfim', false);
    }

    public function test_dashboard_surfaces_scoped_request_attention_and_actionable_documents(): void
    {
        Storage::fake('documents');
        $member = $this->member('Dana Member', 'cfim');
        $other = $this->member('Eli Member', 'chear');
        $document = $this->uploadAs($member, 'Actionable Budget');
        $this->uploadAs($other, 'Foreign Budget');
        CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => 'dashboard-attention-1',
            'created_by' => $other->id,
            'assigned_to' => $member->id,
            'subject' => 'Budget approval needed',
            'payload' => ['description' => 'Review this budget.'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'due_at' => now()->subDay(),
        ]);
        CommitteeRequest::create([
            'committee_key' => 'chear',
            'kind' => CommitteeRequest::KIND_ASSISTANCE,
            'submission_key' => 'dashboard-attention-2',
            'created_by' => $other->id,
            'subject' => 'Foreign request',
            'payload' => ['description' => 'Do not show this.'],
            'status' => CommitteeRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($member)->get('/member/dashboard')->assertOk();

        $response->assertSee('Current responsibilities', false)
            ->assertSee('Budget approval needed', false)
            ->assertDontSee('Foreign request', false)
            ->assertSee(route('member.documents.download', $document), false)
            ->assertSee('Overdue', false);
    }

    public function test_dashboard_request_items_open_their_exact_authorized_detail_dialog(): void
    {
        $member = $this->member('Dana Member', 'cfim');
        $request = CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => 'dashboard-direct-link-1',
            'created_by' => $member->id,
            'assigned_to' => $member->id,
            'subject' => 'Review this request',
            'payload' => ['description' => 'Review this budget.'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ]);

        $this->actingAs($member)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('data-open-modal="committee-request-member-'.$request->id.'"', false)
            ->assertSee('href="'.route('member.committee-requests', ['status' => 'pending']).'"', false);

    }

    public function test_multi_committee_dashboard_follows_active_committee_context(): void
    {
        $member = $this->member('Multi Member', 'cfim');
        UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);
        UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => 'chear',
            'position' => 'Member',
            'active' => true,
        ]);
        CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => 'dashboard-context-1',
            'created_by' => $member->id,
            'subject' => 'CFIM context item',
            'payload' => [],
            'status' => CommitteeRequest::STATUS_PENDING,
        ]);
        CommitteeRequest::create([
            'committee_key' => 'chear',
            'kind' => CommitteeRequest::KIND_ASSISTANCE,
            'submission_key' => 'dashboard-context-2',
            'created_by' => $member->id,
            'subject' => 'CHEAR context item',
            'payload' => [],
            'status' => CommitteeRequest::STATUS_PENDING,
        ]);

        $this->actingAs($member)->post('/member/committee-context', ['committee_key' => 'chear'])->assertRedirect();

        $this->get('/member/dashboard')
            ->assertOk()
            ->assertSee('CHEAR context item', false)
            ->assertDontSee('CFIM context item', false);
    }
}
