<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseSixExportTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $email, string $committee): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
        ]);
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => $committee,
            'position' => 'Member',
            'active' => true,
        ]);

        return $user;
    }

    private function upload(User $user, string $title): Document
    {
        Storage::fake('documents');
        $path = tempnam(sys_get_temp_dir(), 'phase6').'.csv';
        file_put_contents($path, "value\nexample\n");

        $this->actingAs($user)->post(route('member.documents.store'), [
            'title' => $title,
            'file' => new UploadedFile($path, 'fixture.csv', 'text/plain', null, true),
        ])->assertRedirect();

        return Document::query()->where('title', $title)->firstOrFail();
    }

    public function test_admin_export_is_filtered_audited_and_guards_spreadsheet_formulas(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $cfim = $this->member('export-cfim@example.test', 'cfim');
        $chear = $this->member('export-chear@example.test', 'chear');
        $dangerous = $this->upload($cfim, '=HYPERLINK("https://example.test")');
        $this->upload($chear, 'Other committee export row');

        $response = $this->actingAs($admin)->get(route('admin.documents.export', ['committee' => 'cfim']));
        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Other committee export row', $csv);
        $this->assertStringContainsString($dangerous->original_name, $csv);
        $exportActivity = DocumentActivity::query()->where([
            'document_id' => null,
            'user_id' => $admin->id,
            'action' => DocumentActivity::EXPORTED,
        ])->firstOrFail();
        $this->assertSame(1, $exportActivity->meta['total']);
        $this->assertSame(1, $exportActivity->meta['exported']);
    }

    public function test_member_cannot_download_admin_export(): void
    {
        $member = $this->member('export-member@example.test', 'cfim');
        $before = DocumentActivity::query()->where('action', DocumentActivity::EXPORTED)->count();

        $this->actingAs($member)->get(route('admin.documents.export'))->assertForbidden();

        $this->assertSame($before, DocumentActivity::query()->where('action', DocumentActivity::EXPORTED)->count());
    }
}
