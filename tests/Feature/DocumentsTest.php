<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $committee = 'cfim'): User
    {
        $user = new User;
        $user->name = 'Dana '.$committee;
        $user->email = 'dana.'.$committee.'@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->save();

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

    public function test_member_can_download_own_committee_document(): void
    {
        $member = $this->member('cfim');
        $doc = $this->uploadAs($member, 'cfim');

        $this->actingAs($member)->get("/member/documents/{$doc->id}/download")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_member_cannot_download_or_list_other_committee_document(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');

        $outsider = $this->member('chear');

        // Outside the rules the document must not even be known: 404.
        $this->actingAs($outsider)->get("/member/documents/{$doc->id}/download")->assertNotFound();
        $this->actingAs($outsider)->get('/member/documents')->assertOk()->assertDontSee('Budget Q3');
    }

    public function test_member_cannot_upload_into_another_committee_by_tampering(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim');

        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Sneaky',
            'file' => $this->pdfUpload(),
            'committee_key' => 'chear', // ignored: key comes from assignment
        ])->assertRedirect();

        $doc = Document::firstOrFail();
        $this->assertSame('cfim', $doc->committee_key);
        $this->assertSame(0, Document::where('committee_key', 'chear')->count());
    }

    public function test_sharing_grants_access_and_revoking_removes_it(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');
        // Only approved documents may be shared (workflow rule).
        $doc->update(['status' => 'approved']);
        $recipient = $this->member('chear');
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
            'note' => 'For your review',
        ])->assertRedirect();

        $this->actingAs($recipient)->get("/member/documents/{$doc->id}/download")->assertOk();
        $this->actingAs($recipient)->get('/member/documents?tab=shared')->assertOk()->assertSee('Budget Q3');

        $this->actingAs($admin)->delete("/admin/documents/{$doc->id}/shares/chear")->assertRedirect();

        $this->actingAs($recipient)->get("/member/documents/{$doc->id}/download")->assertNotFound();
    }

    public function test_admin_document_cards_open_the_sharing_panel(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');
        // The Send form only renders for approved documents.
        $doc->update(['status' => 'approved']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('data-doc-open-tab="sharing"', false)
            ->assertSee('data-doc-tab="sharing"', false)
            ->assertSee(route('admin.documents.shares.store', $doc), false);
    }

    public function test_document_modal_has_header_close_and_friendly_file_type(): void
    {
        $owner = $this->member('cfim');
        $this->uploadAs($owner, 'cfim');
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get('/admin/documents')->assertOk();

        // Sticky header owns the single title/status row and the close control.
        $page->assertSee('document-modal-head', false)
            ->assertSee('document-modal-title', false)
            ->assertSee('data-close-modal', false)
            ->assertSee('aria-label="Close document details"', false)
            ->assertSee('document-modal-close', false)
            ->assertSee('document-detail-grid', false)
            ->assertDontSee('<div class="document-section-head">', false);

        // Friendly type first, raw MIME kept only as supporting detail.
        $page->assertSee('PDF document', false)
            ->assertSee('application/pdf', false);
    }

    public function test_shared_documents_expose_jump_to_sharing_chips(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');
        $doc->update(['status' => 'approved']);
        $admin = $this->admin();
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", ['committees' => ['chear']]);

        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('data-doc-goto="sharing"', false)
            ->assertSee('document-chip-jump', false);
    }

    public function test_recipients_cannot_reshare_edit_or_delete(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');
        $doc->update(['status' => 'approved']);
        $this->actingAs($this->admin())->post("/admin/documents/{$doc->id}/shares", ['committees' => ['chear']]);

        $recipient = $this->member('chear');

        // Direct member sharing no longer exists (requests/offers only).
        $this->actingAs($recipient)->post("/member/documents/{$doc->id}/shares", ['committees' => ['cads']])->assertNotFound();
        $this->actingAs($recipient)->put("/member/documents/{$doc->id}", ['title' => 'Hijacked'])->assertForbidden();
        $this->actingAs($recipient)->delete("/member/documents/{$doc->id}")->assertForbidden();
    }

    public function test_member_with_no_committee_has_no_document_access(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');

        $loner = new User;
        $loner->name = 'Lonely Member';
        $loner->email = 'lonely@g.batstate-u.edu.ph';
        $loner->password = 'member-pass-1';
        $loner->role = User::ROLE_MEMBER;
        $loner->committee_key = null;
        $loner->save();

        $this->actingAs($loner)->get('/member/documents')->assertOk()->assertDontSee('Budget Q3');
        $this->actingAs($loner)->get("/member/documents/{$doc->id}/download")->assertNotFound();
        $this->actingAs($loner)->post('/member/documents', [
            'title' => 'Nope',
            'file' => $this->pdfUpload(),
        ])->assertForbidden();
    }

    public function test_admin_can_access_everything(): void
    {
        $member = $this->member('cfim');
        $doc = $this->uploadAs($member, 'cfim');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/documents')->assertOk()->assertSee('Budget Q3');
        $this->actingAs($admin)->get("/admin/documents/{$doc->id}/download")->assertOk();
    }

    public function test_member_cannot_reach_admin_documents(): void
    {
        $this->actingAs($this->member())->get('/admin/documents')->assertForbidden();
    }

    public function test_file_validation_rejects_bad_uploads(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim');

        // Executable extension rejected.
        $exe = UploadedFile::fake()->create('evil.exe', 100, 'application/octet-stream');
        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Evil', 'file' => $exe,
        ])->assertSessionHasErrors('file');

        // Content/extension mismatch rejected (text served as .pdf).
        $txtPath = tempnam(sys_get_temp_dir(), 'doctest').'.pdf';
        file_put_contents($txtPath, 'just some plain text, not a pdf at all');
        $fakePdf = new UploadedFile($txtPath, 'fake.pdf', 'text/plain', null, true);
        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Fake', 'file' => $fakePdf,
        ])->assertSessionHasErrors('file');

        // Oversize rejected.
        $big = UploadedFile::fake()->create('big.pdf', 25000, 'application/pdf');
        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Big', 'file' => $big,
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Document::count());
    }

    public function test_upload_size_boundary_around_configured_limit(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim');
        $limitKb = (int) config('documents.max_kb');

        // ~18 MB (the documented allowance) is accepted end-to-end.
        $withinLimit = UploadedFile::fake()->create('eighteen-mb.pdf', $limitKb - 2048, 'application/pdf');
        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Within limit',
            'file' => $withinLimit,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, Document::count());

        // Anything above the configured limit is rejected with the friendly
        // size message, not a bare 413.
        $overLimit = UploadedFile::fake()->create('over-limit.pdf', $limitKb + 1, 'application/pdf');
        $this->actingAs($member)->post('/member/documents', [
            'title' => 'Over limit',
            'file' => $overLimit,
        ])->assertSessionHasErrors([
            'file' => 'The file is too large. Maximum size is '.number_format($limitKb / 1024, 0).' MB.',
        ]);
        $this->assertSame(1, Document::count());
    }

    public function test_php_level_upload_rejection_shows_a_friendly_message(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim');

        // Simulate PHP discarding an over-limit upload: the request carries
        // bytes, but no file reaches validation. The friendly message must name
        // the server limit instead of a bare "required"/413.
        $response = $this->actingAs($member)->call(
            'POST',
            '/member/documents',
            ['title' => 'Huge report'],
            [],
            [],
            [
                // Above upload_max_filesize but within post_max_size: the
                // multipart body is accepted, yet PHP drops the file, which is
                // exactly the window StoreDocumentRequest::withValidator covers.
                'CONTENT_LENGTH' => 1048576,
                'CONTENT_TYPE' => 'multipart/form-data; boundary=----uimtestboundary',
            ],
        );

        $response->assertSessionHasErrors('file');
        $messages = session('errors')->get('file');
        $this->assertTrue(
            collect($messages)->contains(fn (string $message): bool => str_contains($message, 'exceeds the server limit')),
            'An over-limit PHP upload must explain the server limit.'
        );
        $this->assertSame(0, Document::count());
    }

    public function test_files_are_not_reachable_by_any_public_url(): void
    {
        Storage::fake('documents');
        Storage::fake('public');
        $member = $this->member('cfim');
        $doc = $this->uploadAs($member, 'cfim');

        // Stored under a random UUID name on the private disk only.
        Storage::disk('documents')->assertExists($doc->stored_path);
        $this->assertStringNotContainsString('report', $doc->stored_path);
        Storage::disk('public')->assertMissing($doc->stored_path);

        // Guessing the storage path over HTTP resolves to nothing usable.
        // The framework's local-disk serve route rejects unsigned requests
        // (403 outside production, 404 in production); we never sign URLs.
        $this->get('/storage/documents/'.basename($doc->stored_path))->assertClientError();
        $this->get('/storage/'.ltrim($doc->stored_path, '/'))->assertClientError();

        // Guests cannot download even with the exact id.
        $this->post(route('member.logout'))->assertRedirect();
        $this->assertGuest();
        $this->get("/member/documents/{$doc->id}/download")->assertRedirect('/login');
    }

    public function test_admin_listing_shows_count_chips_and_honours_sort(): void
    {
        Storage::fake('documents');
        $admin = $this->admin();
        $member = $this->member('cfim');

        foreach (['Zebra Report', 'Apple Minutes'] as $title) {
            $this->actingAs($member)->post('/member/documents', [
                'title' => $title,
                'file' => $this->pdfUpload(),
            ])->assertRedirect();
        }

        // Count text renders.
        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('placeholder="Search documents"', false)
            ->assertSee('data-header-search', false)
            ->assertSee('id="adminDocFiltersLabel"', false)
            ->assertDontSee('Search title or description', false)
            ->assertSee('2 documents', false);

        // Title ascending puts Apple first.
        $response = $this->actingAs($admin)->get('/admin/documents?sort=title&dir=asc')->assertOk();
        $content = $response->getContent();
        $this->assertLessThan(strpos($content, 'Zebra Report'), strpos($content, 'Apple Minutes'));

        // Active filter renders a removable chip.
        $this->actingAs($admin)->get('/admin/documents?q=Zebra')
            ->assertOk()
            ->assertSee('Search: Zebra', false)
            ->assertSee('Remove filter', false)
            ->assertSee('1 document', false)
            ->assertDontSee('Apple Minutes', false);
    }

    public function test_admin_document_filters_can_return_only_the_results_fragment(): void
    {
        $admin = $this->admin();
        $cfimMember = $this->member('cfim');
        $chearMember = $this->member('chear');
        $this->uploadAs($cfimMember, 'cfim')->update(['title' => 'CFIM Budget']);
        $this->uploadAs($chearMember, 'chear')->update(['title' => 'CHEAR Budget']);

        $this->actingAs($cfimMember)->get('/member/documents?tab=draft&type=pdf&q=Budget')
            ->assertOk()
            ->assertSee('id="member-document-search"', false)
            ->assertSee('name="tab" value="draft"', false)
            ->assertSee('name="type" value="pdf"', false);

        $response = $this->actingAs($admin)
            ->withHeader('X-UIM-Fragment', 'document-results')
            ->get('/admin/documents?q=CFIM&committee=cfim&type=pdf&uploader='.$cfimMember->id.'&sort=title&dir=asc');

        $response->assertOk()
            ->assertSee('data-document-results', false)
            ->assertSee('data-document-grid', false)
            ->assertSee('CFIM Budget', false)
            ->assertDontSee('CHEAR Budget', false)
            ->assertDontSee('adminDocFiltersLabel', false);
    }

    public function test_member_document_fragment_remains_committee_scoped(): void
    {
        $cfimMember = $this->member('cfim');
        $chearMember = $this->member('chear');
        $this->uploadAs($cfimMember, 'cfim')->update(['title' => 'Visible CFIM File']);
        $this->uploadAs($chearMember, 'chear')->update(['title' => 'Private CHEAR File']);

        $response = $this->actingAs($cfimMember)
            ->withHeader('X-UIM-Fragment', 'document-results')
            ->get('/member/documents?tab=draft');

        $response->assertOk()
            ->assertSee('data-document-results', false)
            ->assertSee('Visible CFIM File', false)
            ->assertDontSee('Private CHEAR File', false)
            ->assertDontSee('memberDocFiltersLabel', false);
    }

    public function test_member_listing_empty_state_hides_the_table(): void
    {
        $member = $this->member('cfim');

        $response = $this->actingAs($member)->get('/member/documents')->assertOk();
        $response->assertSee('Upload the first one.', false)
            ->assertDontSee('<th>', false);
    }
}
