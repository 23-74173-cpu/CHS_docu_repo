<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class DebugShareTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $emailOrCommittee = 'cfim', ?string $committee = null, string $position = 'Member'): User
    {
        $committee ??= $emailOrCommittee;
        $email = $committee === $emailOrCommittee
            ? 'dana.'.$committee.'@g.batstate-u.edu.ph'
            : $emailOrCommittee;
        $user = new User;
        $user->name = 'Dana '.$committee;
        $user->email = $email;
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->position = $position;
        $user->save();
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
        $user->admin_role = User::ADMIN_ROLE_ADVISER;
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

    public function test_debug_share(): void
    {
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'cfim');

        $projectHead = $this->member('share-project-head@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('share-reviewer@x.test', 'cfim', 'Member');
        $approver = $this->member('share-approver@x.test', 'cfim', 'Facilitating Officer');
        $this->signInBound($this->adviser())->put(route('admin.committee-workflow-authorities.update'), [
            'actor_password' => 'password',
            'committee_key' => 'cfim',
            'reviewer_ids' => [$projectHead->id],
            'approver_ids' => [$approver->id],
        ])->assertRedirect();

        echo 'Document ID after upload: '.$doc->id.PHP_EOL;
        echo 'Document status after upload: '.$doc->status.PHP_EOL;

        // Only approved documents may be shared (workflow rule).
        $this->actingAs($projectHead)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'pending_review',
            'assigned_reviewer_id' => $reviewer->id,
        ])->assertRedirect();

        $doc->refresh();
        echo 'Document status after pending_review: '.$doc->status.PHP_EOL;

        $this->actingAs($reviewer)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'pending_approval',
        ])->assertRedirect();

        $doc->refresh();
        echo 'Document status after pending_approval: '.$doc->status.PHP_EOL;

        $this->actingAs($approver)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'approved',
        ])->assertRedirect();

        $doc->refresh();
        echo 'Document status after approved: '.$doc->status.PHP_EOL;
        echo 'Document ID after approved: '.$doc->id.PHP_EOL;
        echo 'Document isApproved: '.($doc->isApproved() ? 'true' : 'false').PHP_EOL;

        $recipient = $this->member('chear');
        $admin = $this->admin();

        echo 'Admin canBypassCommitteeScope: '.($admin->canBypassCommitteeScope() ? 'true' : 'false').PHP_EOL;
        echo 'Admin isLegacyAdmin: '.($admin->isLegacyAdmin() ? 'true' : 'false').PHP_EOL;

        // Check if document exists
        $found = Document::find($doc->id);
        echo 'Document found by ID: '.($found ? 'yes' : 'no').PHP_EOL;
        if ($found) {
            echo 'Found document status: '.$found->status.PHP_EOL;
        }

        $response = $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
            'note' => 'For your review',
        ]);

        echo 'Response status: '.$response->getStatusCode().PHP_EOL;
        echo 'Response content: '.$response->getContent().PHP_EOL;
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
}
