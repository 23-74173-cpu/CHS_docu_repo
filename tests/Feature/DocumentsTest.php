<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\DocumentVersions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $email, string $committee = 'cfim', string $position = 'Member'): User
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

    private function admin(): User
    {
        $user = new User;
        $user->name = 'Ari Admin';
        $user->email = 'ari@g.batstate-u.edu.ph';
        $user->password = 'admin-pass-1';
        $user->role = User::ROLE_ADMIN;
        $user->save();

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

    /** Real PDF magic bytes so server-side MIME detection passes. */
    private function pdfUpload(string $name = 'report.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'doctest').'.pdf';
        file_put_contents($path, "%PDF-1.4\n%test\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function uploadAs(User $user, string $committee, ?UploadedFile $file = null): Document
    {
        Storage::fake('documents');
        $this->actingAs($user)->post('/member/documents', [
            'title' => 'Budget Q3',
            'description' => 'Quarterly figures',
            'file' => $file ?? $this->pdfUpload(),
        ])->assertRedirect();

        return Document::where('committee_key', $committee)->firstOrFail();
    }

    private function approveDocument(Document $doc): void
    {
        DocumentVersions::ensureInitial($doc);
        DocumentVersions::markCurrentApproved($doc, $this->adviser());
        $doc->update(['status' => DocumentStatus::Approved->value]);
        $doc->refresh();
    }

    public function test_member_can_download_own_committee_document(): void
    {
        $member = $this->member('member@x.test', 'cfim');
        $doc = $this->uploadAs($member, 'cfim');
        $this->assertDatabaseHas('document_activities', [
            'document_id' => $doc->id,
            'user_id' => $member->id,
            'action' => DocumentActivity::UPLOADED,
        ]);

        $this->actingAs($member)->get("/member/documents/{$doc->id}/download")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_member_cannot_download_or_list_other_committee_document(): void
    {
        $owner = $this->member('owner@x.test', 'cfim');
        $doc = $this->uploadAs($owner, 'cfim');

        $outsider = $this->member('outsider@x.test', 'chear');

        // Outside the rules the document must not even be known: 404.
        $this->actingAs($outsider)->get("/member/documents/{$doc->id}/download")->assertNotFound();
        $this->actingAs($outsider)->get('/member/documents')->assertOk()->assertDontSee('Budget Q3');
    }

    public function test_member_cannot_upload_into_another_committee_by_tampering(): void
    {
        $member = $this->member('member@x.test', 'cfim');

        // The committee_key input is ignored; CommitteeContext derives the key from session/assignments.
        // The upload should succeed but land in the member's actual committee (cfim), not the tampered one (chear).
        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Malicious',
            'description' => 'Trying to inject',
            'file' => $this->pdfUpload(),
            'committee_key' => 'chear',
        ])->assertRedirect();

        // Verify the document was created in the member's actual committee, not the tampered one.
        $this->assertSame(0, Document::where('committee_key', 'chear')->count());
        $this->assertSame(1, Document::where('committee_key', 'cfim')->count());
    }

    public function test_admin_can_upload_on_behalf_of_any_committee(): void
    {
        $admin = $this->admin();

        Storage::fake('documents');
        $this->actingAs($admin)->post('/admin/documents', [
            'title' => 'Admin Upload',
            'description' => 'Admin can choose committee',
            'file' => $this->pdfUpload(),
            'committee_key' => 'chear',
        ])->assertRedirect();

        $this->assertSame(1, Document::where('committee_key', 'chear')->count());
    }

    public function test_sharing_grants_access_and_revoking_removes_it(): void
    {
        $owner = $this->member('owner@x.test', 'cfim');
        $doc = $this->uploadAs($owner, 'cfim');
        // Only approved documents may be shared (workflow rule).
        $projectHead = $this->member('reviewer@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('committee-member-reviewer@x.test', 'cfim');
        $approver = $this->member('approver@x.test', 'cfim', 'Facilitating Officer');
        $this->signInBound($this->adviser())->put(route('admin.committee-workflow-authorities.update'), [
            'actor_password' => 'password',
            'committee_key' => 'cfim',
            // The configured reviewer authority is the submitting Project Head; it assigns a Committee Member.
            'reviewer_ids' => [$projectHead->id],
            'approver_ids' => [$approver->id],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($projectHead)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'pending_review',
            'assigned_reviewer_id' => $reviewer->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($reviewer)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'pending_approval',
        ])->assertRedirect();
        $this->actingAs($approver)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'approved',
        ])->assertRedirect();
        $doc->refresh();
        $recipient = $this->member('recipient@x.test', 'chear');
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
            'note' => 'For your review',
        ])->assertRedirect();

        $this->actingAs($recipient)->get("/member/documents/{$doc->id}/download")->assertOk();
        $this->actingAs($recipient)->get('/member/documents?tab=shared')->assertOk()->assertSee('Budget Q3');

        // Revoking a grant is protected: session-bound administrator plus fresh proof.
        $this->signInBound($admin)->delete("/admin/documents/{$doc->id}/shares/chear", ['actor_password' => 'admin-pass-1'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($recipient)->get("/member/documents/{$doc->id}/download")->assertNotFound();
    }

    public function test_admin_document_cards_open_the_sharing_panel(): void
    {
        $owner = $this->member('owner@x.test', 'cfim');
        $doc = $this->uploadAs($owner, 'cfim');
        // The Send form only renders for approved documents.
        $this->approveDocument($doc);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('data-open-modal="docModal-'.$doc->id.'" data-doc-open-tab="sharing"', false);

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();

        $this->assertSame(1, $doc->shares()->where('committee_key', 'chear')->count());
    }

    public function test_member_cannot_access_sharing_endpoint(): void
    {
        $member = $this->member('member@x.test', 'cfim');
        $doc = $this->uploadAs($member, 'cfim');
        $this->approveDocument($doc);

        $this->actingAs($member)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertForbidden();
    }
}
