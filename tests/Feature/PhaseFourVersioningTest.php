<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeContext;
use App\Services\DocumentRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class PhaseFourVersioningTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $email, string $committee, string $position = 'Member'): User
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
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => null,
        ]);
    }

    private function configure(string $committee, User $reviewer, User $approver): void
    {
        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
                'committee_key' => $committee,
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ])
            ->assertRedirect();
    }

    private function pdf(string $name, string $body): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'phase4').'.pdf';
        file_put_contents($path, "%PDF-1.4\n".$body."\n%%EOF");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function upload(User $uploader, string $title = 'Versioned document'): Document
    {
        $this->actingAs($uploader)->post(route('member.documents.store'), [
            'title' => $title,
            'description' => 'Controlled version history test',
            'file' => $this->pdf('initial.pdf', 'initial-bytes'),
        ])->assertRedirect();

        return Document::query()->where('title', $title)->firstOrFail();
    }

    private function transition(User $actor, Document $document, string $status, ?int $assignedReviewerId = null): void
    {
        $route = $actor->isAdmin() ? 'admin.documents.transitions' : 'member.documents.transitions';

        $this->actingAs($actor)->post(route($route, $document), array_filter([
            'to_status' => $status,
            'assigned_reviewer_id' => $assignedReviewerId,
        ], fn ($value): bool => $value !== null))->assertRedirect()->assertSessionHasNoErrors();
    }

    /** Approved flow: Project Head submits to an assigned Committee Member, who forwards to the FO. */
    private function approve(User $uploader, User $projectHead, User $approver, Document $document): void
    {
        $committeeMember = User::query()->where('email', 'version-committee-member@example.test')->first()
            ?? $this->member('version-committee-member@example.test', $document->committee_key);
        $this->transition($projectHead, $document, DocumentStatus::PendingReview->value, (int) $committeeMember->id);
        $this->transition($committeeMember, $document, DocumentStatus::PendingApproval->value);
        $this->transition($approver, $document, DocumentStatus::Approved->value);
        $this->assertSame(DocumentStatus::Approved->value, $document->refresh()->status);
    }

    public function test_revision_creates_a_new_immutable_binary_and_requires_reapproval(): void
    {
        Storage::fake('documents');
        $uploader = $this->member('version-uploader@example.test', 'cfim');
        $reviewer = $this->member('version-reviewer@example.test', 'cfim', 'Project Head');
        $approver = $this->member('version-approver@example.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $reviewer, $approver);

        $document = $this->upload($uploader);
        $versionOne = $document->currentVersion()->firstOrFail();
        $originalBytes = Storage::disk('documents')->get($versionOne->stored_path);
        $this->approve($uploader, $reviewer, $approver, $document);

        $versionOne->refresh();
        $this->assertSame($approver->id, $versionOne->approved_by);
        $this->assertNotNull($versionOne->approved_at);

        $this->actingAs($uploader)->post(route('member.documents.revisions.store', $document), [
            'file' => $this->pdf('revision.pdf', 'second-version-bytes'),
            'revision_note' => 'Updated financial figures',
        ])->assertRedirect();

        $document->refresh();
        $versionTwo = $document->currentVersion()->firstOrFail();
        $versionOne->refresh();
        $revisionActivity = DocumentActivity::query()
            ->where('document_id', $document->id)
            ->where('user_id', $uploader->id)
            ->where('action', DocumentActivity::REVISION_UPLOADED)
            ->firstOrFail();

        $this->assertSame(DocumentStatus::Draft->value, $document->status);
        $this->assertSame(2, $document->versions()->count());
        $this->assertSame(2, $revisionActivity->meta['version_number']);
        $this->assertNotSame($versionOne->stored_path, $versionTwo->stored_path);
        $this->assertNotSame($versionOne->hash, $versionTwo->hash);
        $this->assertNull($versionTwo->approved_at);
        $this->assertNull($versionTwo->approved_by);
        $this->assertSame($approver->id, $versionOne->approved_by);
        $this->assertSame($originalBytes, Storage::disk('documents')->get($versionOne->stored_path));
        $this->assertTrue(Storage::disk('documents')->exists($versionOne->stored_path));

        $this->approve($uploader, $reviewer, $approver, $document);
        $versionTwo->refresh();
        $versionOne->refresh();
        $this->assertSame(DocumentStatus::Approved->value, $document->refresh()->status);
        $this->assertSame($approver->id, $versionTwo->approved_by);
        $this->assertNotNull($versionTwo->approved_at);
        $this->assertNotNull($versionOne->approved_at);
        $this->assertSame(2, $document->versions()->count());
    }

    public function test_existing_share_remains_pinned_to_approved_binary_during_revision(): void
    {
        Storage::fake('documents');
        $uploader = $this->member('pin-uploader@example.test', 'cfim');
        $reviewer = $this->member('pin-reviewer@example.test', 'cfim', 'Project Head');
        $approver = $this->member('pin-approver@example.test', 'cfim', 'Facilitating Officer');
        $recipient = $this->member('pin-recipient@example.test', 'chear');
        $admin = $this->admin();
        $this->configure('cfim', $reviewer, $approver);

        $document = $this->upload($uploader, 'Pinned share document');
        $this->approve($uploader, $reviewer, $approver, $document);
        $versionOne = $document->currentVersion()->firstOrFail();

        DocumentRequests::shareToCommittees($document->refresh(), ['chear'], $admin->id, [
            'source' => 'admin',
            'expires_at' => now()->addDay(),
        ]);
        $share = $document->shares()->where('committee_key', 'chear')->firstOrFail();
        $this->assertSame($versionOne->id, $share->document_version_id);

        $this->actingAs($uploader)->post(route('member.documents.revisions.store', $document), [
            'file' => $this->pdf('pending-revision.pdf', 'pending-revision-bytes'),
        ])->assertRedirect();
        $versionTwo = $document->refresh()->currentVersion()->firstOrFail();

        $this->actingAs($recipient)->get(route('member.documents.download', $document))->assertOk();
        $this->actingAs($recipient)->get(route('member.documents.versions.download', [$document, $versionOne]))->assertOk();

        $versionDownloadEvents = DocumentActivity::query()
            ->where('document_id', $document->id)
            ->where('action', DocumentActivity::VERSION_DOWNLOADED);
        $this->assertSame(1, $versionDownloadEvents->count());
        $this->assertSame($recipient->id, $versionDownloadEvents->firstOrFail()->user_id);
        $this->assertSame($versionOne->id, $versionDownloadEvents->firstOrFail()->meta['document_version_id']);

        $this->actingAs($recipient)->get(route('member.documents.versions.download', [$document, $versionTwo]))->assertForbidden();
        $this->assertSame(1, $versionDownloadEvents->count());
        $this->assertSame($versionOne->id, $share->refresh()->document_version_id);
    }

    public function test_archiving_keeps_bytes_history_and_restore_does_not_regrant_revoked_access(): void
    {
        Storage::fake('documents');
        $uploader = $this->member('archive-uploader@example.test', 'cfim');
        $reviewer = $this->member('archive-reviewer@example.test', 'cfim', 'Project Head');
        $approver = $this->member('archive-approver@example.test', 'cfim', 'Facilitating Officer');
        $admin = $this->admin();
        $this->configure('cfim', $reviewer, $approver);

        $document = $this->upload($uploader, 'Recoverable document');
        $this->approve($uploader, $reviewer, $approver, $document);
        $version = $document->currentVersion()->firstOrFail();
        $binary = Storage::disk('documents')->get($version->stored_path);

        DocumentRequests::shareToCommittees($document->refresh(), ['chear'], $admin->id, [
            'source' => 'admin',
            'expires_at' => now()->addDay(),
        ]);
        // Grant revocation and document archive are protected: bound sessions plus fresh proof.
        $this->signInBound($admin)->delete(route('admin.documents.shares.destroy', [$document, 'chear']), ['actor_password' => 'password'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->signInBound($uploader)->delete(route('member.documents.destroy', $document), [
            'archive_reason' => 'Superseded record',
            'actor_password' => 'password',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $archived = Document::withTrashed()->findOrFail($document->id);
        $this->assertTrue($archived->trashed());
        $this->assertSame('Superseded record', $archived->archive_reason);
        $this->assertTrue(Storage::disk('documents')->exists($version->stored_path));
        $this->assertSame($binary, Storage::disk('documents')->get($version->stored_path));
        $this->assertSame(1, $archived->versions()->count());
        $this->assertDatabaseMissing('document_shares', ['document_id' => $document->id, 'committee_key' => 'chear']);
        $this->assertTrue(DocumentActivity::query()->where('document_id', $document->id)->where('action', DocumentActivity::ARCHIVED)->exists());

        $this->actingAs($uploader)->get(route('member.documents.download', $document))->assertNotFound();
        // The administrator's earlier bound session was superseded; sign it in again (single session).
        $this->signInBound($admin)->get(route('admin.documents', ['archived' => 1]))->assertOk()->assertSee('Recoverable document');
        $this->post(route('admin.documents.restore', $document))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse($document->fresh()->trashed());
        $this->assertTrue(Storage::disk('documents')->exists($version->stored_path));
        $this->assertSame(0, $document->shares()->active()->count());
        $this->assertTrue(DocumentActivity::query()->where('document_id', $document->id)->where('action', DocumentActivity::RESTORED)->exists());
    }

    public function test_member_cannot_retrieve_another_committees_document_version(): void
    {
        Storage::fake('documents');
        $owner = $this->member('idor-owner@example.test', 'cfim');
        $other = $this->member('idor-other@example.test', 'chear');
        $staleMember = $this->member('idor-stale@example.test', 'cfim');
        $document = $this->upload($owner, 'Private version');
        $version = $document->currentVersion()->firstOrFail();
        $state = fn (): array => [
            'document' => $document->fresh()->getAttributes(),
            'versions' => $document->versions()->orderBy('id')->get()->map(
                fn ($record): array => $record->getAttributes()
            )->all(),
            'activities' => DocumentActivity::query()->where('document_id', $document->id)->orderBy('id')->get()->map(
                fn (DocumentActivity $activity): array => $activity->getAttributes()
            )->all(),
            'files' => collect(Storage::disk('documents')->allFiles())->sort()->mapWithKeys(
                fn (string $path): array => [$path => Storage::disk('documents')->get($path)]
            )->all(),
        ];
        $beforeDeniedRevision = $state();

        $this->actingAs($other)->get(route('member.documents.versions.download', [$document, $version]))->assertNotFound();
        $this->actingAs($other)->post(route('member.documents.revisions.store', $document), [
            'file' => $this->pdf('forbidden.pdf', 'should-not-upload'),
        ])->assertNotFound();
        $this->assertSame($beforeDeniedRevision, $state());

        UserCommitteeAssignment::query()
            ->where('user_id', $staleMember->id)
            ->where('committee_key', 'cfim')
            ->update(['active' => false]);
        $beforeStalePermissionRevision = $state();
        $this->actingAs($staleMember)
            ->withSession([CommitteeContext::SESSION_KEY => 'cfim'])
            ->post(route('member.documents.revisions.store', $document), [
                'file' => $this->pdf('stale-permission.pdf', 'should-not-upload'),
            ])
            ->assertNotFound();
        $this->assertSame($beforeStalePermissionRevision, $state());

        $beforeInvalidRevision = $state();
        $this->actingAs($owner)->post(route('member.documents.revisions.store', $document), [
            'file' => UploadedFile::fake()->create('invalid.php', 10, 'text/plain'),
        ])->assertSessionHasErrors('file');
        $this->assertSame($beforeInvalidRevision, $state());
    }
}
