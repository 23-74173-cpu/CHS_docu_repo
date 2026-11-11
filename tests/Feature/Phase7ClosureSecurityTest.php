<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\DocumentStatusHistory;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\DocumentWorkflowUpdated;
use App\Services\AccountSession;
use App\Services\CommitteeContext;
use App\Services\DocumentVersions;
use App\Services\FolderAccess;
use App\Services\FolderService;
use App\Services\UnifiedSearch;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class Phase7ClosureSecurityTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $committee = 'cfim', string $email = 'member@phase7.test'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'name' => 'Phase 7 Member',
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

    private function documentFor(
        User $owner,
        string $title = 'Approved closure doc',
        string $status = 'approved',
        string $committee = 'cfim',
    ): Document {
        return Document::create([
            'committee_key' => $committee,
            'uploaded_by' => $owner->id,
            'title' => $title,
            'description' => 'Protected content for Phase 7 closure checks.',
            'original_name' => 'closure.pdf',
            'stored_path' => 'phase7/closure.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12,
            'hash' => hash('sha256', $title),
            'status' => $status,
        ]);
    }

    private function persistedDocumentState(Document $document): array
    {
        $attributes = Document::withTrashed()->findOrFail($document->id)->getAttributes();
        ksort($attributes);

        $relatedState = static function (string $model, int $documentId): array {
            return $model::where('document_id', $documentId)
                ->orderBy('id')
                ->get()
                ->map(fn ($record): array => $record->getAttributes())
                ->all();
        };

        return [
            'document' => $attributes,
            'shares' => $relatedState(DocumentShare::class, (int) $document->id),
            'activities' => $relatedState(DocumentActivity::class, (int) $document->id),
            'history' => $relatedState(DocumentStatusHistory::class, (int) $document->id),
            'versions' => $relatedState(DocumentVersion::class, (int) $document->id),
        ];
    }

    private function databaseNotificationFor(User $user): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => DocumentWorkflowUpdated::class,
            'data' => [
                'title' => 'Synthetic notification',
                'body' => 'Synthetic Phase 7 state-preservation record.',
                'url' => route('member.documents'),
                'document_id' => 0,
                'document_title' => 'Synthetic protected document',
            ],
        ]);
    }

    /**
     * @param  array<int, Folder>  $folders
     * @return array<string, mixed>
     */
    private function persistedFolderState(array $folders): array
    {
        $ids = collect($folders)->map(fn (Folder $folder): int => (int) $folder->id)->all();

        return [
            'folders' => Folder::query()->whereIn('id', $ids)->orderBy('id')->get()->map(
                fn (Folder $folder): array => $folder->getAttributes()
            )->all(),
            'children' => Folder::query()->whereIn('parent_id', $ids)->orderBy('id')->get()->map(
                fn (Folder $folder): array => $folder->getAttributes()
            )->all(),
            'activities' => FolderActivity::query()->whereIn('folder_id', $ids)->orderBy('id')->get()->map(
                fn (FolderActivity $activity): array => $activity->getAttributes()
            )->all(),
            'grants' => FolderGrant::query()->whereIn('folder_id', $ids)->orderBy('id')->get()->map(
                fn (FolderGrant $grant): array => $grant->getAttributes()
            )->all(),
        ];
    }

    public function test_unauthorized_share_write_is_rejected_without_database_mutation(): void
    {
        $owner = $this->member('cfim', 'owner@phase7.test');
        $other = $this->member('chear', 'other@phase7.test');
        $executive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
        $document = $this->documentFor($owner);

        foreach ([$other, $executive] as $actor) {
            $before = $this->persistedDocumentState($document);
            $this->actingAs($actor)
                ->post(route('admin.documents.shares.store', $document), [
                    'committees' => ['chear'],
                ])
                ->assertForbidden();
            $this->assertSame($before, $this->persistedDocumentState($document));
        }

        $this->assertDatabaseMissing('document_shares', [
            'document_id' => $document->id,
            'committee_key' => 'chear',
        ]);
    }

    public function test_expired_committee_share_denies_direct_download_without_audit_mutation(): void
    {
        $this->travelTo('2026-11-01 00:00:00');
        Storage::fake('documents')->put('phase7/closure.pdf', '%PDF-1.4 test fixture');

        $owner = $this->member('cfim', 'owner2@phase7.test');
        $reader = $this->member('chear', 'reader@phase7.test');
        $document = $this->documentFor($owner);
        $version = DocumentVersions::ensureInitial($document);

        $share = DocumentShare::create([
            'document_id' => $document->id,
            'document_version_id' => $version->id,
            'committee_key' => 'chear',
            'shared_by' => $owner->id,
            'expires_at' => now()->addHour(),
            'source' => DocumentShare::SOURCE_ADMIN,
        ]);

        $this->actingAs($reader)
            ->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get('/member/documents/'.$document->id.'/download')
            ->assertOk();

        $activityCount = DocumentActivity::where('document_id', $document->id)
            ->where('action', DocumentActivity::DOWNLOADED)
            ->count();
        $this->assertSame(1, $activityCount);
        $downloadActivity = DocumentActivity::where('document_id', $document->id)
            ->where('action', DocumentActivity::DOWNLOADED)
            ->firstOrFail();
        $this->assertSame($reader->id, $downloadActivity->user_id);
        $this->assertSame($version->id, $downloadActivity->meta['document_version_id']);

        $share->update(['expires_at' => now()->subHour()]);
        $beforeDeniedRequest = $this->persistedDocumentState($document);

        $this->actingAs($reader)
            ->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get('/member/documents/'.$document->id.'/download')
            ->assertNotFound();

        $this->assertSame($beforeDeniedRequest, $this->persistedDocumentState($document));
    }

    public function test_unassigned_member_cannot_create_a_document_or_leave_file_or_audit_records(): void
    {
        Storage::fake('documents');
        $member = $this->member('cfim', 'unassigned@phase7.test');
        UserCommitteeAssignment::where('user_id', $member->id)->update(['active' => false]);
        $member->forceFill(['committee_key' => null])->save();
        $before = [
            'documents' => Document::count(),
            'versions' => DocumentVersion::count(),
            'activities' => DocumentActivity::count(),
            'files' => Storage::disk('documents')->allFiles(),
        ];

        $this->actingAs($member)->post(route('member.documents.store'), [
            'title' => 'Unauthorized document',
            'file' => UploadedFile::fake()->createWithContent('denied.pdf', "%PDF-1.4\n%%EOF\n"),
        ])->assertForbidden();

        $this->assertSame($before, [
            'documents' => Document::count(),
            'versions' => DocumentVersion::count(),
            'activities' => DocumentActivity::count(),
            'files' => Storage::disk('documents')->allFiles(),
        ]);
    }

    public function test_same_committee_non_owner_cannot_mutate_document_or_restore_another_owners_archive(): void
    {
        Storage::fake('documents')->put('phase7/closure.pdf', '%PDF-1.4 protected bytes');
        $owner = $this->member('cfim', 'owner-mutations@phase7.test');
        $other = $this->member('cfim', 'other-mutations@phase7.test');
        $document = $this->documentFor($owner, 'Protected workflow document', 'pending_review');
        $cfimRoot = FolderAccess::committeeRoot('cfim') ?? throw new \LogicException('CFIM root is missing.');
        $documentState = fn (Document $record): array => [
            'database' => $this->persistedDocumentState($record),
            'files' => Storage::disk('documents')->allFiles(),
            'binary' => Storage::disk('documents')->get('phase7/closure.pdf'),
        ];

        $attempts = [
            fn () => $this->actingAs($other)->put(route('member.documents.update', $document), [
                'title' => 'Changed by another member',
                'description' => 'Unauthorized update',
            ])->assertForbidden(),
            fn () => $this->actingAs($other)->post(route('member.documents.move', $document), [
                'folder_id' => $cfimRoot->id,
            ])->assertForbidden(),
            fn () => $this->actingAs($other)->post(route('member.documents.transitions', $document), [
                'to_status' => 'pending_approval',
            ])->assertForbidden(),
            fn () => $this->actingAs($other)->delete(route('member.documents.destroy', $document))->assertForbidden(),
        ];

        foreach ($attempts as $attempt) {
            $before = $documentState($document);
            $attempt();
            $this->assertSame($before, $documentState($document));
        }

        $archivedDocument = $this->documentFor($owner, 'Protected archived document');
        $archivedDocument->delete();
        $executive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
        $beforeRestore = $documentState($archivedDocument);

        $this->actingAs($executive)
            ->post(route('admin.documents.restore', $archivedDocument->id))
            ->assertForbidden();

        $this->assertSame($beforeRestore, $documentState($archivedDocument));
    }

    public function test_different_committee_cannot_create_or_mutate_folders_without_state_changes(): void
    {
        $owner = $this->member('cfim', 'folder-owner@phase7.test');
        $other = $this->member('chear', 'folder-other@phase7.test');
        $cfimRoot = FolderAccess::committeeRoot('cfim') ?? throw new \LogicException('CFIM root is missing.');
        $chearRoot = FolderAccess::committeeRoot('chear') ?? throw new \LogicException('CHEAR root is missing.');
        $folder = FolderService::create($owner, $cfimRoot, 'Protected committee folder');
        $archivedFolder = FolderService::create($owner, $cfimRoot, 'Protected archived folder');
        FolderService::archive($owner, $archivedFolder);
        $folderSet = [$cfimRoot, $chearRoot, $folder, $archivedFolder];

        $attempts = [
            fn () => $this->actingAs($other)->post(route('member.folders.store'), [
                'parent_id' => $cfimRoot->id,
                'name' => 'Unauthorized child',
            ])->assertNotFound(),
            fn () => $this->actingAs($other)->put(route('member.folders.update', $folder), [
                'name' => 'Renamed across committees',
            ])->assertNotFound(),
            fn () => $this->actingAs($other)->post(route('member.folders.move', $folder), [
                'parent_id' => $chearRoot->id,
                'updated_at' => $folder->updated_at?->toIso8601String(),
            ])->assertNotFound(),
            fn () => $this->actingAs($other)->post(route('member.folders.archive', $folder))->assertNotFound(),
            fn () => $this->actingAs($other)->delete(route('member.folders.destroy', $folder))->assertNotFound(),
            fn () => $this->actingAs($other)->post(route('member.folders.restore', $archivedFolder))->assertNotFound(),
        ];

        foreach ($attempts as $attempt) {
            $before = $this->persistedFolderState($folderSet);
            $attempt();
            $this->assertSame($before, $this->persistedFolderState($folderSet));
        }
    }

    public function test_expired_shared_folder_grant_denies_direct_id_access(): void
    {
        $this->travelTo('2026-11-01 00:00:00');
        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $reader = $this->member('chear', 'folder-reader@phase7.test');
        $sharedRoot = FolderAccess::sharedRoot() ?? throw new \LogicException('Shared root is missing.');
        $grant = FolderService::grant($adviser, $sharedRoot, 'committee', 'chear', false, now()->addHour());

        $this->actingAs($reader)
            ->get('/member/documents?view=folders&folder='.$sharedRoot->id)
            ->assertOk();

        $grant->update(['expires_at' => now()->subHour()]);
        $beforeDeniedRequest = $this->persistedFolderState([$sharedRoot]);

        $this->actingAs($reader)
            ->get('/member/documents?view=folders&folder='.$sharedRoot->id)
            ->assertNotFound();

        $this->assertSame($beforeDeniedRequest, $this->persistedFolderState([$sharedRoot]));
    }

    public function test_denied_document_request_decisions_preserve_request_shares_and_notifications(): void
    {
        $requester = $this->member('cfim', 'request-owner@phase7.test');
        $recipient = $this->member('chear', 'request-recipient@phase7.test');
        $outsider = $this->member('cads', 'request-outsider@phase7.test');
        $request = DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST,
            'type' => DocumentRequest::TYPE_DOCUMENT_ACCESS,
            'from_committee_key' => 'cfim',
            'to_committee_key' => 'chear',
            'created_by' => $requester->id,
            'subject' => 'Synthetic protected access request',
            'purpose' => 'Denied-write state-preservation check.',
            'status' => DocumentRequest::STATUS_PENDING,
        ]);
        $candidate = $this->documentFor($requester, 'Request decision candidate');
        $this->databaseNotificationFor($recipient);

        $snapshot = fn (): array => [
            'request' => $request->fresh()->getAttributes(),
            'shares' => $request->shares()->orderBy('id')->get()->map(fn (DocumentShare $share): array => $share->getAttributes())->all(),
            'notifications' => DB::table('notifications')
                ->whereIn('notifiable_id', [$requester->id, $recipient->id, $outsider->id])
                ->orderBy('id')
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all(),
            'activities' => DocumentActivity::query()
                ->where('meta->request_id', $request->id)
                ->orderBy('id')
                ->get()
                ->map(fn (DocumentActivity $activity): array => $activity->getAttributes())
                ->all(),
        ];

        foreach ([
            [$outsider, 'decline', 404],
            [$requester, 'approve', 403],
        ] as [$actor, $decision, $expectedStatus]) {
            $before = $snapshot();
            $payload = [
                'decision' => $decision,
                'response_note' => 'Unauthorized decision attempt.',
            ];
            if ($decision === 'approve') {
                $payload['document_ids'] = [$candidate->id];
            }
            $response = $this->actingAs($actor)->post(route('member.requests.decide', $request), $payload);
            $expectedStatus === 404 ? $response->assertNotFound() : $response->assertForbidden();
            $this->assertSame($before, $snapshot());
        }

        $this->assertSame(DocumentRequest::STATUS_PENDING, $request->fresh()->status);
    }

    public function test_denied_workflow_authority_change_preserves_authorities_and_audit_events(): void
    {
        $authorizedReviewer = $this->member('cfim', 'authority-reviewer@phase7.test');
        $authorizedApprover = $this->member('cfim', 'authority-approver@phase7.test');
        $forgedReviewer = $this->member('chear', 'authority-forged-reviewer@phase7.test');
        CommitteeWorkflowAuthority::create([
            'committee_key' => 'cfim',
            'stage' => CommitteeWorkflowAuthority::STAGE_REVIEW,
            'user_id' => $authorizedReviewer->id,
            'active' => true,
        ]);
        CommitteeWorkflowAuthority::create([
            'committee_key' => 'cfim',
            'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL,
            'user_id' => $authorizedApprover->id,
            'active' => true,
        ]);

        $beforeAuthorities = CommitteeWorkflowAuthority::query()->orderBy('id')->get()->map(
            fn (CommitteeWorkflowAuthority $authority): array => $authority->getAttributes()
        )->all();
        $beforeEvents = DB::table('committee_workflow_authority_events')->orderBy('id')->get()->map(
            fn (object $event): array => (array) $event
        )->all();

        $this->actingAs($forgedReviewer)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'committee_key' => 'cfim',
                'reviewer_ids' => [$forgedReviewer->id],
                'approver_ids' => [],
            ])
            ->assertForbidden();

        $this->assertSame($beforeAuthorities, CommitteeWorkflowAuthority::query()->orderBy('id')->get()->map(
            fn (CommitteeWorkflowAuthority $authority): array => $authority->getAttributes()
        )->all());
        $this->assertSame($beforeEvents, DB::table('committee_workflow_authority_events')->orderBy('id')->get()->map(
            fn (object $event): array => (array) $event
        )->all());
    }

    public function test_notification_owner_mismatch_cannot_mark_another_users_notification_read(): void
    {
        $owner = $this->member('cfim', 'notification-owner@phase7.test');
        $outsider = $this->member('chear', 'notification-outsider@phase7.test');
        $notification = $this->databaseNotificationFor($owner);
        $before = $notification->fresh()->getAttributes();
        ksort($before);

        $this->actingAs($outsider)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $after = DatabaseNotification::query()->findOrFail($notification->id)->getAttributes();
        ksort($after);
        $this->assertSame($before, $after);
        $this->assertNull($after['read_at']);
    }

    public function test_revoked_committee_assignment_denies_list_and_direct_id_access(): void
    {
        $member = $this->member('cfim', 'revoked@phase7.test');
        $document = $this->documentFor($member, 'Revoked Committee Document');

        UserCommitteeAssignment::where('user_id', $member->id)
            ->where('committee_key', 'cfim')
            ->update(['active' => false]);
        $member->forceFill(['committee_key' => null])->save();

        $this->actingAs($member)
            ->get('/member/documents')
            ->assertOk()
            ->assertDontSee('Revoked Committee Document');

        $this->actingAs($member)
            ->get('/member/documents/'.$document->id.'/download')
            ->assertNotFound();

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'title' => 'Revoked Committee Document',
        ]);
        $this->assertDatabaseHas('user_committee_assignments', [
            'user_id' => $member->id,
            'committee_key' => 'cfim',
            'active' => false,
        ]);
    }

    public function test_committee_switch_and_assignment_revocation_hide_search_counts_and_document_metadata(): void
    {
        $member = $this->member('cfim', 'multi-committee@phase7.test');
        UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => 'chear',
            'position' => 'Member',
            'active' => true,
        ]);
        $member = $member->fresh();
        $cfimDocument = $this->documentFor($member, 'Phase 7 CFIM marker');
        $chearDocument = $this->documentFor($member, 'Phase 7 CHEAR marker', 'approved', 'chear');

        $this->withSession([CommitteeContext::SESSION_KEY => 'cfim'])
            ->actingAs($member)
            ->get(route('member.search', ['q' => 'Phase 7']))
            ->assertOk()
            ->assertSee('Phase 7 CFIM marker')
            ->assertDontSee('Phase 7 CHEAR marker');

        $cfimResults = UnifiedSearch::run($member, 'cfim', 'Phase 7');
        $this->assertSame(1, $cfimResults['groups']['documents']['count']);

        $this->post(route('member.committee-context.update'), ['committee_key' => 'chear'])
            ->assertRedirect()
            ->assertSessionHas(CommitteeContext::SESSION_KEY, 'chear');

        $this->get(route('member.search', ['q' => 'Phase 7']))
            ->assertOk()
            ->assertSee('Phase 7 CHEAR marker')
            ->assertDontSee('Phase 7 CFIM marker');

        $chearResults = UnifiedSearch::run($member, 'chear', 'Phase 7');
        $this->assertSame(1, $chearResults['groups']['documents']['count']);

        UserCommitteeAssignment::query()
            ->where('user_id', $member->id)
            ->where('committee_key', 'chear')
            ->update(['active' => false]);
        $member = $member->fresh();
        $this->actingAs($member);
        $beforeRevokedAccess = [
            'cfim' => $this->persistedDocumentState($cfimDocument),
            'chear' => $this->persistedDocumentState($chearDocument),
        ];

        $this->get(route('member.search', ['q' => 'Phase 7']))
            ->assertOk()
            ->assertSee('Phase 7 CFIM marker')
            ->assertDontSee('Phase 7 CHEAR marker');
        $this->get(route('member.documents.download', $chearDocument))
            ->assertNotFound();

        $this->assertSame(1, UnifiedSearch::run($member, 'cfim', 'Phase 7')['groups']['documents']['count']);
        $this->assertSame($beforeRevokedAccess, [
            'cfim' => $this->persistedDocumentState($cfimDocument),
            'chear' => $this->persistedDocumentState($chearDocument),
        ]);
    }

    public function test_stale_member_session_is_signed_out_without_changing_document_state(): void
    {
        $member = $this->member('cfim', 'stale@phase7.test');
        $document = $this->documentFor($member);

        $member->forceFill([
            'active_session_id' => 'stale-session-marker',
            'remember_token' => 'stale-remember-token',
        ])->save();
        AccountSession::forget($member);

        $before = $this->persistedDocumentState($document);

        $this->actingAs($member)
            ->get('/member/documents')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertSame($before, $this->persistedDocumentState($document));
        $this->assertSame('stale-session-marker', $member->fresh()->active_session_id);
    }
}
