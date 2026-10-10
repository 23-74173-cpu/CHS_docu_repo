<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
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
            ->assertSee('Unassigned', false)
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
        $this->assertStringContainsString('<strong>1</strong>', $content);
        $this->assertStringContainsString('<strong>0</strong>', $content);

        // Roster has no emails; profile card keeps identity.
        $response->assertSee('Dana Member', false);
    }

    public function test_shared_documents_appear_with_sender(): void
    {
        Storage::fake('documents');
        $owner = $this->member('Dana Member', 'cfim');
        $recipient = $this->member('Eli Member', 'chear');

        $doc = $this->uploadAs($owner, 'Shared Budget');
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
}
