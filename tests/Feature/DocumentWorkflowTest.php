<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Exceptions\DocumentTransitionException;
use App\Jobs\SendMemberEmail;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentStatusHistory;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\DocumentWorkflowUpdated;
use App\Services\DocumentRequests;
use App\Services\DocumentWorkflow;
use App\Services\FolderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

/**
 * Internal document approval workflow: Project Head submission -> assigned
 * Committee Member review -> Facilitating Officer approval, plus sharing
 * guards and request integration.
 * Authority always comes from CommitteeWorkflowAuthorities (position +
 * configured authority row), never from hardcoded role checks.
 */
class DocumentWorkflowTest extends TestCase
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

    private function adviser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
            'admin_position' => null,
        ]);
    }

    private function legacyAdmin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
    }

    private function executive(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
    }

    private function configure(string $committee, User|array $reviewer, User|array $approver): void
    {
        $this->signInBound($this->adviser())
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
                'committee_key' => $committee,
                'reviewer_ids' => array_map(fn (User $user): int => (int) $user->id, is_array($reviewer) ? $reviewer : [$reviewer]),
                'approver_ids' => array_map(fn (User $user): int => (int) $user->id, is_array($approver) ? $approver : [$approver]),
            ])
            ->assertRedirect();
    }

    private function pdfUpload(string $name = 'report.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'doctest').'.pdf';
        file_put_contents($path, "%PDF-1.4\n%test\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function uploadAs(User $user, string $title = 'Workflow Doc'): Document
    {
        Storage::fake('documents');
        $this->actingAs($user)->post('/member/documents', [
            'title' => $title,
            'file' => $this->pdfUpload(),
        ])->assertRedirect();

        return Document::where('title', $title)->firstOrFail();
    }

    private function transitionAs(User $user, Document $doc, string $to, ?string $feedback = null, bool $override = false, ?int $assignedReviewerId = null)
    {
        $payload = array_filter([
            'to_status' => $to,
            'feedback' => $feedback,
            'override' => $override ? '1' : null,
            'assigned_reviewer_id' => $assignedReviewerId,
        ], fn ($v): bool => $v !== null);

        $route = $user->isAdmin() ? 'admin.documents.transitions' : 'member.documents.transitions';

        return $this->actingAs($user)->post(route($route, $doc), $payload);
    }

    private function submitAs(User $projectHead, Document $doc, User $committeeMemberReviewer)
    {
        return $this->transitionAs($projectHead, $doc, 'pending_review', assignedReviewerId: (int) $committeeMemberReviewer->id);
    }

    public function test_full_path_draft_review_approval_approved(): void
    {
        Notification::fake();
        $uploader = $this->member('uploader@x.test', 'cfim');
        $projectHead = $this->member('ph@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm-reviewer@x.test', 'cfim');
        $approver = $this->member('fo@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);

        $doc = $this->uploadAs($uploader);
        $this->assertSame('draft', $doc->status);

        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();
        $this->assertSame('pending_review', $doc->refresh()->status);
        $this->actingAs($reviewer)->get('/member/documents?tab=pending_review')
            ->assertOk()
            ->assertSee('Current stage: Committee Member review', false)
            ->assertSee('Assigned Committee Member reviewer: '.e($reviewer->name), false)
            ->assertSee('Forward for FO approval', false);

        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
        $this->assertSame('pending_approval', $doc->refresh()->status);

        $this->transitionAs($approver, $doc, 'approved')->assertRedirect();
        $this->assertSame('approved', $doc->refresh()->status);

        // Status history + activity trail recorded every step.
        $this->assertSame(
            ['pending_review', 'pending_approval', 'approved'],
            DocumentStatusHistory::where('document_id', $doc->id)->orderBy('id')->pluck('to_status')->all()
        );
        foreach (['submitted', 'review_forwarded', 'approved'] as $action) {
            $this->assertTrue(
                DocumentActivity::where('document_id', $doc->id)->where('action', $action)->exists(),
                "Missing activity {$action}"
            );
        }

        // Ownership never changed.
        $this->assertSame('cfim', $doc->refresh()->committee_key);
        $this->assertSame($uploader->id, $doc->refresh()->uploaded_by);

        // Next actors were notified through the existing notification system.
        Notification::assertSentTo($reviewer, DocumentWorkflowUpdated::class);
        Notification::assertSentTo($approver, DocumentWorkflowUpdated::class);
        Notification::assertSentTo($uploader, DocumentWorkflowUpdated::class);
    }

    public function test_full_path_works_for_all_committees_and_emails_only_authorized_recipients(): void
    {
        Bus::fake();
        config(['email-notifications.enabled' => true, 'mail.default' => 'array']);

        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $uploader = $this->member("up-{$committee}@x.test", $committee);
            $projectHead = $this->member("ph-{$committee}@x.test", $committee, 'Project Head');
            $reviewer = $this->member("cm-{$committee}@x.test", $committee);
            $approver = $this->member("fo-{$committee}@x.test", $committee, 'Facilitating Officer');
            foreach ([$uploader, $projectHead, $reviewer, $approver] as $member) {
                $member->forceFill(['email_verified_at' => now()])->save();
            }
            $this->configure($committee, $projectHead, $approver);

            $doc = $this->uploadAs($uploader, "Doc {$committee}");
            $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();
            $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
            $this->transitionAs($approver, $doc, 'approved')->assertRedirect();
            $this->assertSame('approved', $doc->refresh()->status);

            $this->assertSame(1, DB::table('notification_emails')->where('user_id', $reviewer->id)->count());
            $this->assertSame(1, DB::table('notification_emails')->where('user_id', $uploader->id)->count());
            $this->assertSame(0, DB::table('notification_emails')->whereIn('user_id', [$projectHead->id, $approver->id])->count());
        }

        Bus::assertDispatchedTimes(SendMemberEmail::class, 6);
    }

    public function test_return_and_reject_paths_with_resubmission(): void
    {
        $uploader = $this->member('up2@x.test', 'cfim');
        $projectHead = $this->member('ph2@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm2@x.test', 'cfim');
        $approver = $this->member('fo2@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Return Doc');

        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();

        // Return without feedback is rejected by validation (toast errors).
        $activitiesBeforeInvalidReturn = DocumentActivity::query()->where('document_id', $doc->id)->count();
        $this->transitionAs($reviewer, $doc, 'revision_required')
            ->assertRedirect()->assertSessionHasErrors('feedback');
        $this->assertSame('pending_review', $doc->refresh()->status);
        $this->assertSame($activitiesBeforeInvalidReturn, DocumentActivity::query()->where('document_id', $doc->id)->count());

        $this->transitionAs($reviewer, $doc, 'revision_required', 'Fix the totals')->assertRedirect();
        $this->assertSame('revision_required', $doc->refresh()->status);

        // The Project Head resubmits to the same assigned Committee Member;
        // an FO send-back returns directly to Committee Member review.
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();
        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
        $this->transitionAs($approver, $doc, 'pending_review', 'Recheck section two')->assertRedirect();
        $this->assertSame('pending_review', $doc->refresh()->status);

        // Forward again, then reject with a reason.
        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
        $activitiesBeforeInvalidReject = DocumentActivity::query()->where('document_id', $doc->id)->count();
        $this->transitionAs($approver, $doc, 'rejected')
            ->assertRedirect()->assertSessionHasErrors('feedback');
        $this->assertSame($activitiesBeforeInvalidReject, DocumentActivity::query()->where('document_id', $doc->id)->count());
        $this->transitionAs($approver, $doc, 'rejected', 'Out of scope')->assertRedirect();
        $this->assertSame('rejected', $doc->refresh()->status);

        // Rejected is terminal: further transitions fail as toast errors.
        $activitiesBeforeTerminalAttempt = DocumentActivity::query()->where('document_id', $doc->id)->count();
        $this->transitionAs($uploader, $doc, 'pending_review')->assertRedirect()->assertSessionHasErrors('workflow');
        $this->assertSame($activitiesBeforeTerminalAttempt, DocumentActivity::query()->where('document_id', $doc->id)->count());

        foreach ([
            DocumentActivity::REVIEW_RETURNED => 1,
            DocumentActivity::RESUBMITTED => 1,
            DocumentActivity::REVIEW_FORWARDED => 2,
            DocumentActivity::APPROVAL_RETURNED => 1,
            DocumentActivity::REJECTED => 1,
        ] as $action => $expectedCount) {
            $this->assertSame($expectedCount, DocumentActivity::query()
                ->where('document_id', $doc->id)
                ->where('action', $action)
                ->count(), "Unexpected {$action} audit-event count.");
        }
    }

    public function test_new_draft_from_rejected_copies_metadata_and_links_original(): void
    {
        Storage::fake('documents');
        $uploader = $this->member('up3@x.test', 'cfim');
        $projectHead = $this->member('ph3@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm3@x.test', 'cfim');
        $approver = $this->member('fo3@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Doomed Doc');
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();
        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
        $this->transitionAs($approver, $doc, 'rejected', 'Wrong file')->assertRedirect();

        $this->actingAs($uploader)->post('/member/documents', [
            'title' => 'Doomed Doc',
            'description' => 'Corrected upload',
            'file' => $this->pdfUpload(),
            'copy_from' => $doc->id,
        ])->assertRedirect();

        $copy = Document::where('description', 'Corrected upload')->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertNotSame($doc->stored_path, $copy->stored_path);
        $this->assertTrue(
            DocumentActivity::where('document_id', $copy->id)->where('action', 'copied')
                ->where('meta->copied_from', $doc->id)->exists()
        );
        $this->assertSame(1, $copy->versions()->count());
        $this->assertSame(1, $copy->statusHistories()->where('meta->copied_from', $doc->id)->count());
        $this->assertSame(1, $copy->activities()->where('action', DocumentActivity::COPIED)->count());
        Storage::disk('documents')->assertExists($copy->stored_path);
    }

    public function test_cross_committee_copy_rejects_before_creating_draft_or_file(): void
    {
        $uploader = $this->member('copy-cross@x.test', 'cfim');
        UserCommitteeAssignment::create([
            'user_id' => $uploader->id,
            'committee_key' => 'chear',
            'position' => 'Member',
            'active' => true,
        ]);
        $original = $this->uploadAs($uploader, 'Original');
        $original->update(['status' => 'rejected']);
        $count = Document::query()->count();
        $files = Storage::disk('documents')->allFiles();

        $this->actingAs($uploader)->withSession(['active_committee_key' => 'chear'])
            ->postJson('/member/documents', [
                'title' => 'Cross committee copy',
                'file' => $this->pdfUpload(),
                'copy_from' => $original->id,
            ])->assertStatus(422);

        $this->assertSame($count, Document::query()->count());
        $this->assertSame($files, Storage::disk('documents')->allFiles());
    }

    public function test_non_rejected_copy_source_rejects_before_creating_draft_or_file(): void
    {
        $uploader = $this->member('copy-draft@x.test', 'cfim');
        $original = $this->uploadAs($uploader, 'Still a draft');
        $count = Document::query()->count();
        $files = Storage::disk('documents')->allFiles();

        $this->actingAs($uploader)->postJson('/member/documents', [
            'title' => 'Copy of a draft',
            'file' => $this->pdfUpload(),
            'copy_from' => $original->id,
        ])->assertForbidden();

        $this->assertSame($count, Document::query()->count());
        $this->assertSame($files, Storage::disk('documents')->allFiles());
        $this->assertFalse(
            DocumentActivity::where('action', DocumentActivity::COPIED)
                ->where('meta->copied_from', $original->id)->exists()
        );
    }

    public function test_upload_rechecks_stale_copy_source_before_storage(): void
    {
        $uploader = $this->member('copy-stale@x.test', 'cfim');
        $original = $this->uploadAs($uploader, 'Stale source');
        $original->update(['status' => 'rejected']);
        $staleSource = $original->fresh();
        $original->update(['status' => 'draft']);
        $count = Document::query()->count();
        $files = Storage::disk('documents')->allFiles();

        try {
            DocumentWorkflow::uploadDraft($uploader, 'cfim', $this->pdfUpload(), ['title' => 'Stale copy'], copySource: $staleSource);
            $this->fail('A stale rejected source was accepted.');
        } catch (AuthorizationException) {
            $this->assertSame($count, Document::query()->count());
            $this->assertSame($files, Storage::disk('documents')->allFiles());
        }
    }

    public function test_intentional_second_copy_is_not_deduplicated_by_content(): void
    {
        $uploader = $this->member('copy-second@x.test', 'cfim');
        $original = $this->uploadAs($uploader, 'Rejected source');
        $original->update(['status' => 'rejected']);
        $copies = [];
        foreach ([1, 2] as $attempt) {
            $copies[] = DocumentWorkflow::uploadDraft($uploader, 'cfim', $this->pdfUpload(), ['title' => 'Intentional copy'], copySource: $original);
        }

        $this->assertNotSame($copies[0]->id, $copies[1]->id);
        $this->assertNotSame($copies[0]->stored_path, $copies[1]->stored_path);
        foreach ($copies as $copy) {
            $this->assertSame(1, $copy->activities()->where('action', DocumentActivity::COPIED)->count());
            $this->assertSame(1, $copy->statusHistories()->where('meta->copied_from', $original->id)->count());
        }
    }

    public function test_unauthorized_self_approval_and_stage_skipping_blocked(): void
    {
        $uploader = $this->member('up4@x.test', 'cfim');
        $regular = $this->member('reg4@x.test', 'cfim');
        $projectHead = $this->member('ph4@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm4@x.test', 'cfim');
        $approver = $this->member('fo4@x.test', 'cfim', 'Facilitating Officer');
        $other = $this->member('chear4@x.test', 'chear');
        $loner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => null]);
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Gated Workflow Doc');

        // Guests have no access.
        $this->post(route('member.logout'))->assertRedirect();
        $this->assertGuest();
        $this->post(route('member.documents.transitions', $doc), ['to_status' => 'pending_review'])
            ->assertRedirect('/login');

        // Unassigned members see nothing.
        $this->actingAs($loner)->get("/member/documents/{$doc->id}/download")->assertNotFound();

        $this->transitionAs($uploader, $doc, 'pending_review', assignedReviewerId: (int) $reviewer->id)->assertForbidden();
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();

        // Regular members and other committees cannot review.
        $this->transitionAs($regular, $doc, 'pending_approval')->assertForbidden();
        $this->transitionAs($other, $doc, 'pending_approval')->assertNotFound();

        // An unassigned member and the uploader cannot review, and the Project Head
        // submitter cannot skip stages (refused outright).
        $this->transitionAs($uploader, $doc, 'pending_approval')->assertForbidden();
        $this->transitionAs($projectHead, $doc, 'approved')->assertForbidden();

        // Separation of duties is enforced inside the service too.
        $this->assertSame('pending_review', $doc->refresh()->status);
    }

    public function test_assigned_committee_member_must_still_have_an_active_committee_assignment(): void
    {
        $uploader = $this->member('inactive-review-uploader@x.test', 'cfim');
        $projectHead = $this->member('inactive-review-ph@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('inactive-review-cm@x.test', 'cfim');
        $approver = $this->member('inactive-review-fo@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Inactive Reviewer Doc');
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();

        UserCommitteeAssignment::query()
            ->where('user_id', $reviewer->id)
            ->where('committee_key', 'cfim')
            ->update(['active' => false]);

        // Without an active assignment the document is no longer visible: a concealed 404.
        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertNotFound();
        $this->assertSame(DocumentStatus::PendingReview->value, $doc->refresh()->status);
    }

    public function test_double_submit_applies_once(): void
    {
        $uploader = $this->member('up5@x.test', 'cfim');
        $projectHead = $this->member('ph5@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm5@x.test', 'cfim');
        $approver = $this->member('fo5@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Double Doc');

        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();
        // Double click is idempotent: success message, no duplicate history.
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, DocumentStatusHistory::where('document_id', $doc->id)->count());
        $this->assertSame('pending_review', $doc->refresh()->status);
    }

    public function test_concurrent_transitions_produce_one_winner(): void
    {
        $uploader = $this->member('up6@x.test', 'cfim');
        $projectHead = $this->member('ph6@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm6@x.test', 'cfim');
        $approver = $this->member('fo6@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Race Doc');
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();

        // Two reviewers racing to forward: row lock + status re-check means
        // the second attempt lands on the new state and fails cleanly.
        $first = DocumentWorkflow::forwardToApproval($reviewer, $doc);
        $this->assertSame('pending_approval', $first->status);

        try {
            DocumentWorkflow::forwardToApproval($reviewer, $doc->refresh());
            $this->fail('The second concurrent forward must not apply twice.');
        } catch (DocumentTransitionException $e) {
            $this->assertMatchesRegularExpression('/already in that state|cannot move/i', $e->getMessage());
        }

        $this->assertSame(2, DocumentStatusHistory::where('document_id', $doc->id)->count());
    }

    public function test_adviser_override_needs_reason_and_audit(): void
    {
        $adviser = $this->adviser();
        $uploader = $this->member('up7@x.test', 'cfim');
        $reviewer = $this->member('ph7@x.test', 'cfim', 'Project Head');
        $approver = $this->member('fo7@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $reviewer, $approver);
        $doc = $this->uploadAs($uploader, 'Override Doc');

        // Non-advisers cannot override.
        $this->transitionAs($uploader, $doc, 'approved', 'shortcut', true)->assertForbidden();

        // Override without a reason fails.
        $this->transitionAs($adviser, $doc, 'approved', null, true)
            ->assertRedirect()->assertSessionHasErrors('workflow');

        $this->transitionAs($adviser, $doc, 'approved', 'Emergency release', true)->assertRedirect();
        $doc->refresh();
        $this->assertSame('approved', $doc->status);
        $history = DocumentStatusHistory::where('document_id', $doc->id)->firstOrFail();
        $this->assertTrue((bool) $history->is_override);
        $this->assertTrue(
            DocumentActivity::where('document_id', $doc->id)->where('action', 'override')->exists()
        );
    }

    public function test_legacy_documents_stay_accessible_as_approved(): void
    {
        Storage::fake('documents');
        $owner = $this->member('legacy@x.test', 'cfim');
        $doc = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'title' => 'Legacy Doc',
            'original_name' => 'legacy.pdf',
            'stored_path' => 'legacy.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => hash('sha256', 'legacy'),
            'status' => DocumentStatus::Approved->value,
        ]);

        $this->assertTrue($owner->can('view', $doc));
        $this->actingAs($owner)->get("/member/documents/{$doc->id}/download")->assertNotFound();
        Storage::disk('documents')->put('legacy.pdf', 'bytes');
        $this->actingAs($owner)->get("/member/documents/{$doc->id}/download")->assertOk();
    }

    public function test_only_approved_documents_shareable(): void
    {
        Storage::fake('documents');
        $admin = $this->legacyAdmin();
        $uploader = $this->member('up8@x.test', 'cfim');
        $doc = $this->uploadAs($uploader, 'Draft Share Doc');

        // Policy + service both refuse drafts.
        $this->assertFalse($admin->can('share', $doc));
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertForbidden();

        // The sharing form stays hidden with an explanation.
        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('Sharing unlocks after approval', false);

        $doc->update(['status' => 'approved']);
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();
    }

    public function test_already_active_recipient_blocked_and_resend_after_expiry(): void
    {
        Storage::fake('documents');
        $admin = $this->legacyAdmin();
        $uploader = $this->member('up9@x.test', 'cfim');
        $doc = $this->uploadAs($uploader, 'Resend Doc');
        $doc->update(['status' => 'approved']);

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();

        // UI state: the active committee checkbox is disabled.
        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('Already has access', false);

        // A repeated batch skips the active grant without refreshing or duplicating it.
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status', 'Document sent to 0 recipient(s). Skipped 1 already-active recipient(s).');
        $this->assertSame(1, $doc->shares()->where('committee_key', 'chear')->count());

        // After expiry the committee is selectable again with a label.
        $doc->shares()->where('committee_key', 'chear')->update(['expires_at' => now()->subHour()]);
        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('Expired — resend', false);
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();

        // Audit shows grant, then re-grant, as separate events.
        $this->assertSame(2, DocumentActivity::where('document_id', $doc->id)->where('action', 'shared')->count());
        $this->assertSame(1, $doc->shares()->where('committee_key', 'chear')->count());
    }

    public function test_revoked_recipient_selectable_again_with_history(): void
    {
        Storage::fake('documents');
        $admin = $this->legacyAdmin();
        $uploader = $this->member('up10@x.test', 'cfim');
        $doc = $this->uploadAs($uploader, 'Revoke Doc');
        $doc->update(['status' => 'approved']);

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", ['committees' => ['chear']])->assertRedirect();
        // Revoking a grant is protected: session-bound administrator plus fresh proof
        // (the factory's default password).
        $this->signInBound($admin)->delete("/admin/documents/{$doc->id}/shares/chear", ['actor_password' => 'password'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('Revoked — can resend', false);

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", ['committees' => ['chear']])->assertRedirect();

        $actions = DocumentActivity::where('document_id', $doc->id)->orderBy('id')->pluck('action')->all();
        $this->assertContains('shared', $actions);
        $this->assertContains('unshared', $actions);
        $this->assertSame(2, collect($actions)->filter(fn ($a): bool => $a === 'shared')->count());
    }

    public function test_sharing_tab_renders_all_recipient_states_from_records(): void
    {
        Storage::fake('documents');
        $admin = $this->legacyAdmin();
        $uploader = $this->member('up-states@x.test', 'cfim');
        $doc = $this->uploadAs($uploader, 'States Doc');
        $doc->update(['status' => 'approved']);

        // Available: no share rows and no activity — selectable, labelled.
        $content = $this->actingAs($admin)->get('/admin/documents')->assertOk()->getContent();
        $this->assertStringContainsString('· Available', $content);
        $this->assertStringNotContainsString('Already has access', $content);
        $this->assertStringNotContainsString('Expired — resend', $content);
        $this->assertStringNotContainsString('Revoked — can resend', $content);
        $this->assertDoesNotMatchRegularExpression('/value="chear"\s+disabled/', $content);

        // Already has access: active share row disables the checkbox.
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();
        $content = $this->actingAs($admin)->get('/admin/documents')->assertOk()->getContent();
        $this->assertStringContainsString('Already has access', $content);
        $this->assertMatchesRegularExpression('/value="chear"\s+disabled/', $content);

        // Revoked: share row deleted, activity record retained — selectable again.
        // Revoking a grant is protected: session-bound administrator plus fresh proof
        // (the factory's default password).
        $this->signInBound($admin)->delete("/admin/documents/{$doc->id}/shares/chear", ['actor_password' => 'password'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $content = $this->actingAs($admin)->get('/admin/documents')->assertOk()->getContent();
        $this->assertStringContainsString('Revoked — can resend', $content);
        $this->assertStringNotContainsString('Already has access', $content);
        $this->assertDoesNotMatchRegularExpression('/value="chear"\s+disabled/', $content);

        // Expired: stale share row retained — selectable again with a label.
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();
        $doc->shares()->where('committee_key', 'chear')->update(['expires_at' => now()->subHour()]);
        $content = $this->actingAs($admin)->get('/admin/documents')->assertOk()->getContent();
        $this->assertStringContainsString('Expired — resend', $content);
        $this->assertStringNotContainsString('Already has access', $content);
        $this->assertDoesNotMatchRegularExpression('/value="chear"\s+disabled/', $content);
    }

    public function test_concurrent_shares_produce_one_active_grant(): void
    {
        Storage::fake('documents');
        $admin = $this->legacyAdmin();
        $uploader = $this->member('up11@x.test', 'cfim');
        $doc = $this->uploadAs($uploader, 'Race Share Doc');
        $doc->update(['status' => 'approved']);

        DocumentRequests::shareToCommittees($doc, ['chear'], $admin->id, [
            'source' => 'admin',
            'expires_at' => now()->addDay(),
        ]);

        $result = DocumentRequests::shareToCommittees($doc->refresh(), ['chear'], $admin->id, [
            'source' => 'admin',
            'expires_at' => now()->addDay(),
        ]);
        $this->assertSame([], $result['granted']);
        $this->assertSame(['chear'], $result['skipped']);

        $this->assertSame(1, $doc->shares()->where('committee_key', 'chear')->count());
    }

    public function test_request_approval_grants_once_and_skips_duplicates(): void
    {
        Storage::fake('documents');
        $requester = $this->member('req12@x.test', 'cfim');
        $approver = $this->member('app12@x.test', 'chear');
        $doc = $this->uploadAs($approver, 'Requestable Doc');
        $doc->update(['status' => 'approved', 'committee_key' => 'chear']);

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'Need it',
            'purpose' => 'Review',
        ])->assertRedirect();
        $req = DocumentRequest::firstOrFail();

        // Pre-share through Admin Send, then approve the request: no second grant.
        $admin = $this->legacyAdmin();
        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", ['committees' => ['cfim']])->assertRedirect();

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame('approved', $req->fresh()->status);
        $this->assertSame(1, $doc->shares()->where('committee_key', 'cfim')->count());
    }

    public function test_request_rejection_needs_reason_and_notifies_requester(): void
    {
        Storage::fake('documents');
        $requester = $this->member('req13@x.test', 'cfim');
        $approver = $this->member('app13@x.test', 'chear');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'Need figures',
            'purpose' => 'Review',
        ])->assertRedirect();
        $req = DocumentRequest::firstOrFail();

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'decline',
        ])->assertRedirect()->assertSessionHasErrors('response_note');

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'decline',
            'response_note' => 'Not this quarter',
        ])->assertRedirect();

        $this->assertSame('declined', $req->fresh()->status);
        $this->assertSame(1, $requester->notifications()->count());
    }

    public function test_executive_direct_share_states_and_download_auth(): void
    {
        Storage::fake('documents');
        $admin = $this->legacyAdmin();
        $president = $this->executive();
        $uploader = $this->member('up14@x.test', 'cfim');
        $projectHead = $this->member('exec-project-head@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('exec-reviewer@x.test', 'cfim');
        $approver = $this->member('exec-approver@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);
        $doc = $this->uploadAs($uploader, 'Exec Doc');
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();
        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
        $this->transitionAs($approver, $doc, 'approved')->assertRedirect();

        $this->actingAs($admin)->post("/admin/documents/{$doc->id}/shares", [
            'users' => [$president->id],
            'no_expiry' => true,
        ])->assertRedirect();

        $this->actingAs($president)->get("/admin/documents/{$doc->id}/download")->assertOk();
        $this->actingAs($admin)->get('/admin/documents')
            ->assertOk()
            ->assertSee('Already has access', false);

        // Ownership is immutable by workflow or sharing.
        $this->assertSame('cfim', $doc->refresh()->committee_key);
        $this->assertSame($uploader->id, $doc->refresh()->uploaded_by);
    }

    public function test_library_tabs_counts_badges_and_queue(): void
    {
        $uploader = $this->member('up15@x.test', 'cfim');
        $projectHead = $this->member('ph15@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('cm15@x.test', 'cfim');
        $approver = $this->member('fo15@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);

        $draft = $this->uploadAs($uploader, 'Tab Draft');
        $this->submitAs($projectHead, $draft, $reviewer)->assertRedirect();
        FolderService::placeDocumentUnfiled($uploader, $draft);

        // Workflow state does not replace or erase a user's personal placement.
        $response = $this->actingAs($uploader)->get('/member/documents?tab=pending_review&folder=personal')->assertOk();
        $response->assertSee('Pending Review', false);
        $response->assertSee('Tab Draft', false);

        // Reviewer queue shows the awaiting item; URL sync works per tab.
        $this->actingAs($reviewer)->get('/member/documents?tab=queue')->assertOk()->assertSee('Tab Draft', false);
        $this->actingAs($projectHead)->get('/member/documents?tab=queue')->assertOk()->assertDontSee('Tab Draft', false);
        $this->actingAs($approver)->get('/member/documents?tab=queue')->assertOk()->assertDontSee('Tab Draft', false);
    }

    public function test_project_head_cannot_submit_without_a_different_active_committee_member_reviewer(): void
    {
        Notification::fake();
        $adviser = $this->adviser();
        $solePh = $this->member('sole-ph@x.test', 'cfim', 'Project Head');
        UserCommitteeAssignment::create([
            'user_id' => $solePh->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);
        $approver = $this->member('sole-ph-fo@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $solePh, $approver);

        $doc = $this->uploadAs($solePh, 'Sole PH Doc');
        $this->transitionAs($solePh, $doc, 'pending_review', assignedReviewerId: (int) $solePh->id)
            ->assertRedirect()->assertSessionHasErrors('workflow');

        $this->assertSame('draft', $doc->refresh()->status);
        $this->assertSame(0, DocumentStatusHistory::where('document_id', $doc->id)->count());
        Notification::assertNotSentTo($adviser, DocumentWorkflowUpdated::class);
    }

    public function test_facilitating_officer_uploader_cannot_make_the_final_decision(): void
    {
        Notification::fake();
        $adviser = $this->adviser();
        $projectHead = $this->member('sole-fo-ph@x.test', 'cfim', 'Project Head');
        $reviewer = $this->member('sole-fo-cm@x.test', 'cfim');
        $soleFo = $this->member('sole-fo@x.test', 'cfim', 'Facilitating Officer');
        $backupFo = $this->member('backup-fo@x.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, [$soleFo, $backupFo]);

        $doc = $this->uploadAs($soleFo, 'Sole FO Doc');
        $this->submitAs($projectHead, $doc, $reviewer)->assertRedirect();

        $this->transitionAs($reviewer, $doc, 'pending_approval')->assertRedirect();
        $this->transitionAs($soleFo, $doc, 'approved')->assertForbidden();
        $this->transitionAs($backupFo, $doc, 'approved')->assertRedirect();
        $this->assertSame(DocumentStatus::Approved->value, $doc->refresh()->status);
        Notification::assertNotSentTo($adviser, DocumentWorkflowUpdated::class);
    }
}
