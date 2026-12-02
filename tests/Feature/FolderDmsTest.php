<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeContext;
use App\Services\CommitteeRegistry;
use App\Services\DocumentVersions;
use App\Services\FolderAccess;
use App\Services\FolderProvisioner;
use App\Services\FolderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class FolderDmsTest extends TestCase
{
    use ProtectedActionFixtures;

    protected function setUp(): void
    {
        parent::setUp();

        // Some destructive suite-level tests truncate shared tables. The
        // migration normally provisions roots; restore them if they were
        // wiped before this class runs.
        if (Folder::query()->whereNull('parent_id')->count() === 0) {
            FolderProvisioner::ensureAll();
        }
    }

    private function member(string $committee = 'cfim', ?string $email = null): User
    {
        $user = new User;
        $user->name = 'Dana '.$committee;
        $user->email = $email ?? 'dana.'.$committee.'@g.batstate-u.edu.ph';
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
        $user->email = 'ari.folder@g.batstate-u.edu.ph';
        $user->password = 'admin-pass-1';
        $user->role = User::ROLE_ADMIN;
        $user->save();

        return $user;
    }

    private function root(string $committee): Folder
    {
        return Folder::query()
            ->whereNull('parent_id')
            ->where('scope', Folder::SCOPE_COMMITTEE)
            ->where('committee_key', $committee)
            ->firstOrFail();
    }

    private function shared(): Folder
    {
        return Folder::query()
            ->whereNull('parent_id')
            ->where('scope', Folder::SCOPE_SHARED)
            ->firstOrFail();
    }

    private function pdf(string $name = 'report.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'foldertest').'.pdf';
        file_put_contents($path, "%PDF-1.4\n%test\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function uploadAs(User $user, ?Folder $folder = null, string $title = 'Budget Q3'): Document
    {
        Storage::fake('documents');
        $data = ['title' => $title, 'description' => 'Quarterly figures', 'file' => $this->pdf()];
        if ($folder !== null) {
            $data['folder_id'] = $folder->id;
        }

        $this->actingAs($user)->post('/member/documents', $data)->assertRedirect();

        return Document::query()->where('title', $title)->firstOrFail();
    }

    /**
     * Approve through the version pipeline so shared recipients have a real
     * approved binary to download; status alone is not downloadable.
     */
    private function approve(Document $doc, User $actor): void
    {
        DocumentVersions::ensureInitial($doc);
        DocumentVersions::markCurrentApproved($doc, $actor);
        $doc->update(['status' => 'approved']);
        $doc->refresh();
    }

    private function createFolder(User $user, Folder $parent, string $name, ?string $activeCommittee = null): Folder
    {
        $request = $this->actingAs($user);
        if ($activeCommittee !== null) {
            $request->withSession([CommitteeContext::SESSION_KEY => $activeCommittee]);
        }
        $request->post('/member/folders', [
            'parent_id' => $parent->id,
            'name' => $name,
            'tab' => 'draft',
        ])->assertRedirect();

        return Folder::query()->where('parent_id', $parent->id)->where('name', $name)->firstOrFail();
    }

    public function test_all_configured_committee_roots_and_shared_root_exist_and_are_idempotent(): void
    {
        $expected = count(CommitteeRegistry::keys()) + 1;
        $this->assertSame($expected, Folder::query()->whereNull('parent_id')->count());

        foreach (CommitteeRegistry::keys() as $committeeKey) {
            $this->assertNotNull(FolderAccess::committeeRoot($committeeKey));
        }
        $this->assertNotNull(FolderAccess::sharedRoot());

        FolderProvisioner::ensureAll();

        $this->assertSame($expected, Folder::query()->whereNull('parent_id')->count());
    }

    public function test_every_configured_committee_root_is_visible_to_its_member(): void
    {
        foreach (CommitteeRegistry::keys() as $committeeKey) {
            $member = $this->member($committeeKey, 'folder.'.$committeeKey.'@example.test');
            $root = $this->root($committeeKey);

            $this->actingAs($member)
                ->get('/member/documents?folder='.$root->id)
                ->assertOk()
                ->assertSee(e($root->name), false);
        }
    }

    public function test_member_can_create_nested_folders_and_see_breadcrumbs(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');

        $minutes = $this->createFolder($member, $root, 'Meeting minutes');
        $nested = $this->createFolder($member, $minutes, '2026');

        $this->assertSame(1, $minutes->depth);
        $this->assertSame(2, $nested->depth);
        $this->assertDatabaseHas('folder_activities', [
            'folder_id' => $nested->id,
            'action' => FolderActivity::CREATED,
            'user_id' => $member->id,
        ]);

        $this->actingAs($member)
            ->get('/member/documents?view=folders&folder='.$nested->id.'&tab=draft')
            ->assertOk()
            ->assertSee('Meeting minutes')
            ->assertSee('2026')
            ->assertSee('Recent activity')
            ->assertSee('aria-current="page"', false);
        // Folder activity loads into the folder information dialog from its JSON endpoint.
        $activity = $this->actingAs($member)->getJson(route('member.folders.info', $nested))->assertOk()->json('activity');
        $this->assertContains('Created', array_column($activity, 'action'));
    }

    public function test_folder_rename_and_move_record_actor_and_transition_metadata(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');
        $source = $this->createFolder($member, $root, 'Audit source');
        $destination = $this->createFolder($member, $root, 'Audit destination');
        $folder = $this->createFolder($member, $source, 'Before rename');

        $this->actingAs($member)->put('/member/folders/'.$folder->id, [
            'name' => 'After rename',
            'updated_at' => $folder->updated_at?->toIso8601String(),
        ])->assertRedirect();

        $renamed = FolderActivity::query()
            ->where('folder_id', $folder->id)
            ->where('action', FolderActivity::RENAMED)
            ->firstOrFail();
        $this->assertSame($member->id, $renamed->user_id);
        $this->assertSame('Before rename', $renamed->meta['from']);
        $this->assertSame('After rename', $renamed->meta['to']);

        $folder = $folder->fresh();
        $this->actingAs($member)->post('/member/folders/'.$folder->id.'/move', [
            'parent_id' => $destination->id,
            'updated_at' => $folder->updated_at?->toIso8601String(),
        ])->assertRedirect();

        $moved = FolderActivity::query()
            ->where('folder_id', $folder->id)
            ->where('action', FolderActivity::MOVED)
            ->firstOrFail();
        $this->assertSame($member->id, $moved->user_id);
        $this->assertSame($source->id, $moved->meta['from_parent_id']);
        $this->assertSame($destination->id, $moved->meta['to_parent_id']);
    }

    public function test_duplicate_names_are_case_insensitive_and_limited_to_siblings(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');
        $this->createFolder($member, $root, 'Minutes');

        $this->actingAs($member)->post('/member/folders', [
            'parent_id' => $root->id,
            'name' => '  minutes  ',
            'tab' => 'draft',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Folder::query()->where('parent_id', $root->id)->where('name', 'Minutes')->count());

        $other = $this->createFolder($member, $root, 'Policies');
        $this->createFolder($member, $other, 'Minutes');
        $this->assertSame(2, Folder::query()->where('name', 'Minutes')->count());
    }

    public function test_depth_limit_and_cycle_prevention_are_enforced(): void
    {
        $member = $this->member('cfim');
        $parent = $this->root('cfim');
        $chain = [];

        for ($level = 1; $level <= Folder::MAX_DEPTH; $level++) {
            $parent = $this->createFolder($member, $parent, 'Level '.$level);
            $chain[] = $parent;
        }

        $this->actingAs($member)->post('/member/folders', [
            'parent_id' => $parent->id,
            'name' => 'Level 5',
            'tab' => 'draft',
        ])->assertSessionHasErrors('parent_id');

        $first = $chain[0];
        $descendant = $chain[1];

        $this->actingAs($member)->post('/member/folders/'.$first->id.'/move', [
            'parent_id' => $descendant->id,
            'updated_at' => $first->updated_at?->toIso8601String(),
            'tab' => 'draft',
        ])->assertSessionHasErrors('parent_id');

        $this->assertSame($first->parent_id, $first->fresh()->parent_id);
    }

    public function test_archived_folders_disappear_and_can_be_restored_or_deleted_when_empty(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');
        $folder = $this->createFolder($member, $root, 'Old minutes');

        $this->signInBound($member)->post('/member/folders/'.$folder->id.'/archive', [
            'actor_password' => 'member-pass-1',
            'tab' => 'draft',
        ])->assertRedirect();

        $this->assertNotNull($folder->fresh()->archived_at);
        $this->assertDatabaseHas('folder_activities', [
            'folder_id' => $folder->id,
            'user_id' => $member->id,
            'action' => FolderActivity::ARCHIVED,
        ]);
        $this->actingAs($member)->get('/member/documents?view=folders&folder='.$folder->id)->assertNotFound();
        $this->actingAs($member)->put('/member/folders/'.$folder->id, [
            'name' => 'Renamed archived',
            'tab' => 'draft',
        ])->assertSessionHasErrors('folder');
        $this->actingAs($member)->post('/member/folders/'.$folder->id.'/move', [
            'parent_id' => $root->id,
            'tab' => 'draft',
        ])->assertSessionHasErrors('folder');
        $this->actingAs($member)->get('/member/documents?view=folders&folder='.$root->id.'&archived=1')
            ->assertOk()
            ->assertSee('Old minutes')
            ->assertSee('Restore');

        $this->actingAs($member)->post('/member/folders/'.$folder->id.'/restore', [
            'tab' => 'draft',
        ])->assertRedirect();
        $this->assertNull($folder->fresh()->archived_at);
        $this->assertDatabaseHas('folder_activities', [
            'folder_id' => $folder->id,
            'user_id' => $member->id,
            'action' => FolderActivity::RESTORED,
        ]);

        $this->signInBound($member)->delete('/member/folders/'.$folder->id, ['tab' => 'draft', 'actor_password' => 'member-pass-1'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
        $this->assertTrue(FolderActivity::query()
            ->whereNull('folder_id')
            ->where('user_id', $member->id)
            ->where('action', FolderActivity::DELETED)
            ->where('meta->name', 'Old minutes')
            ->exists());
    }

    public function test_non_empty_folders_cannot_be_deleted_and_archived_destinations_reject_writes(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');
        $folder = $this->createFolder($member, $root, 'With files');
        $this->uploadAs($member, $folder, 'Inside folder');

        $deleteActivityCount = FolderActivity::query()->where('action', FolderActivity::DELETED)->count();
        $this->signInBound($member)->delete('/member/folders/'.$folder->id, ['actor_password' => 'member-pass-1'])
            ->assertSessionHasErrors('folder');
        $this->assertDatabaseHas('folders', ['id' => $folder->id]);
        $this->assertSame($deleteActivityCount, FolderActivity::query()->where('action', FolderActivity::DELETED)->count());

        $archived = $this->createFolder($member, $root, 'Archived parent');
        FolderService::archive($member, $archived);

        $this->actingAs($member)->post('/member/folders', [
            'parent_id' => $archived->id,
            'name' => 'Child',
            'tab' => 'draft',
        ])->assertForbidden();
    }

    public function test_cross_committee_folder_idor_is_a_404_for_view_and_mutation(): void
    {
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $chearRoot = $this->root('chear');
        $chearChild = $this->createFolder($chear, $chearRoot, 'CHEAR private');

        $this->actingAs($cfim)->get('/member/documents?folder='.$chearRoot->id)->assertNotFound();
        $this->actingAs($cfim)->get('/member/documents?folder='.$chearChild->id)->assertNotFound();

        $this->actingAs($cfim)->post('/member/folders', [
            'parent_id' => $chearRoot->id,
            'name' => 'Intrusion',
            'tab' => 'draft',
        ])->assertNotFound();

        $this->actingAs($cfim)->put('/member/folders/'.$chearChild->id, [
            'name' => 'Renamed by outsider',
            'tab' => 'draft',
        ])->assertNotFound();

        $this->signInBound($cfim)->delete('/member/folders/'.$chearChild->id, ['actor_password' => 'member-pass-1'])->assertNotFound();

        $cfimChild = $this->createFolder($cfim, $this->root('cfim'), 'CFIM movable');
        $this->actingAs($cfim)->post('/member/folders/'.$cfimChild->id.'/move', [
            'parent_id' => $chearRoot->id,
            'updated_at' => $cfimChild->updated_at?->toIso8601String(),
            'tab' => 'draft',
        ])->assertNotFound();

        $this->assertSame('CHEAR private', $chearChild->fresh()->name);
        $this->assertSame($this->root('cfim')->id, $cfimChild->fresh()->parent_id);
    }

    public function test_revoked_assignment_removes_folder_access(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');
        $assignment = UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
            'expires_at' => null,
        ]);

        $this->actingAs($member)->get('/member/documents?folder='.$root->id)->assertOk();

        $assignment->update(['active' => false]);

        $this->actingAs($member)->get('/member/documents?folder='.$root->id)->assertNotFound();
        $this->actingAs($member)->get('/member/documents')->assertOk();
    }

    public function test_shared_area_requires_explicit_grant_and_manage_is_separate(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $shared = $this->shared();

        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$shared->id)->assertNotFound();

        $beforeGrants = $shared->grants()->orderBy('id')->get()->map(
            fn (FolderGrant $grant): array => $grant->getAttributes()
        )->all();
        $beforeActivities = FolderActivity::query()->where('folder_id', $shared->id)->orderBy('id')->get()->map(
            fn (FolderActivity $activity): array => $activity->getAttributes()
        )->all();
        $this->actingAs($cfim)->post('/admin/folders/'.$shared->id.'/grants', [
            'subject_type' => 'committee',
            'subject' => 'cfim',
            'can_manage' => 1,
        ])->assertForbidden();
        $this->assertSame($beforeGrants, $shared->grants()->orderBy('id')->get()->map(
            fn (FolderGrant $grant): array => $grant->getAttributes()
        )->all());
        $this->assertSame($beforeActivities, FolderActivity::query()->where('folder_id', $shared->id)->orderBy('id')->get()->map(
            fn (FolderActivity $activity): array => $activity->getAttributes()
        )->all());

        $this->signInBound($admin)->post('/admin/folders/'.$shared->id.'/grants', [
            'actor_password' => 'admin-pass-1',
            'subject_type' => 'committee',
            'subject' => 'cfim',
            'can_manage' => 0,
        ])->assertRedirect();
        $viewGrant = $shared->grants()->where('committee_key', 'cfim')->firstOrFail();
        $grantActivity = FolderActivity::query()
            ->where('folder_id', $shared->id)
            ->where('action', FolderActivity::GRANTED)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($admin->id, $grantActivity->user_id);
        $this->assertSame($viewGrant->id, $grantActivity->meta['grant_id']);
        $this->assertFalse($grantActivity->meta['can_manage']);

        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$shared->id)->assertOk();
        $this->actingAs($chear)->get('/member/documents?view=folders&folder='.$shared->id)->assertNotFound();

        $this->actingAs($cfim)->post('/member/folders', [
            'parent_id' => $shared->id,
            'name' => 'View only attempt',
            'tab' => 'draft',
        ])->assertNotFound();

        $this->signInBound($admin)->post('/admin/folders/'.$shared->id.'/grants', [
            'actor_password' => 'admin-pass-1',
            'subject_type' => 'committee',
            'subject' => 'cfim',
            'can_manage' => 1,
        ])->assertRedirect();
        $manageGrantActivity = FolderActivity::query()
            ->where('folder_id', $shared->id)
            ->where('action', FolderActivity::GRANTED)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($admin->id, $manageGrantActivity->user_id);
        $this->assertTrue($manageGrantActivity->meta['can_manage']);

        $created = $this->createFolder($cfim, $shared, 'Council minutes');
        $this->assertSame(Folder::SCOPE_SHARED, $created->scope);
        $this->assertNull($created->committee_key);

        $grant = $shared->grants()->where('committee_key', 'cfim')->firstOrFail();
        $this->signInBound($admin)->delete('/admin/folders/'.$shared->id.'/grants/'.$grant->id, ['actor_password' => 'admin-pass-1'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $revoked = FolderActivity::query()
            ->where('folder_id', $shared->id)
            ->where('action', FolderActivity::REVOKED)
            ->firstOrFail();
        $this->assertSame($admin->id, $revoked->user_id);
        $this->assertSame($grant->id, $revoked->meta['grant_id']);

        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$shared->id)->assertNotFound();
    }

    public function test_expired_shared_grant_and_user_grants_are_evaluated(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $shared = $this->shared();

        FolderService::grant($admin, $shared, 'committee', 'cfim', false, now()->subDay());
        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$shared->id)->assertNotFound();

        $grant = FolderService::grant($admin, $shared, 'user', $cfim->id, true);
        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$shared->id)->assertOk();

        FolderService::revokeGrant($admin, $shared, $grant);
        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$shared->id)->assertNotFound();
    }

    public function test_unknown_grant_subject_is_rejected(): void
    {
        $admin = $this->admin();
        $shared = $this->shared();

        $this->signInBound($admin)->post('/admin/folders/'.$shared->id.'/grants', [
            'actor_password' => 'admin-pass-1',
            'subject_type' => 'committee',
            'subject' => 'not-a-committee',
            'can_manage' => 1,
        ])->assertSessionHasErrors('subject');
    }

    public function test_document_permissions_are_independent_from_folder_grants(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $shared = $this->shared();

        $this->signInBound($admin)->post('/admin/folders/'.$shared->id.'/grants', [
            'actor_password' => 'admin-pass-1',
            'subject_type' => 'committee',
            'subject' => 'cfim',
            'can_manage' => 1,
        ])->assertRedirect();
        $this->signInBound($admin)->post('/admin/folders/'.$shared->id.'/grants', [
            'actor_password' => 'admin-pass-1',
            'subject_type' => 'committee',
            'subject' => 'chear',
            'can_manage' => 0,
        ])->assertRedirect();

        $doc = $this->uploadAs($cfim, $shared, 'CFIM shared placement');
        $this->approve($doc, $admin);

        $this->actingAs($chear)->get('/member/documents?view=folders&folder='.$shared->id)
            ->assertOk()
            ->assertDontSee('CFIM shared placement');
        $this->actingAs($chear)->get('/member/documents/'.$doc->id.'/download')->assertNotFound();
        $this->actingAs($cfim)->get('/member/documents/'.$doc->id.'/download')->assertOk();

        // Re-bind the administrator: its earlier bound session was superseded (single session).
        $this->signInBound($admin)->post('/admin/documents/'.$doc->id.'/shares', [
            'committees' => ['chear'],
            'note' => 'Explicit document share',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($chear)->get('/member/documents?view=folders&folder='.$shared->id)
            ->assertOk()
            ->assertSee('CFIM shared placement');
        $this->actingAs($chear)->get('/member/documents/'.$doc->id.'/download')->assertOk();
    }

    public function test_folder_grant_does_not_open_a_foreign_committee_folder(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $cfimRoot = $this->root('cfim');
        $doc = $this->uploadAs($cfim, $cfimRoot, 'CFIM approved');
        $this->approve($doc, $admin);

        $this->actingAs($admin)->post('/admin/documents/'.$doc->id.'/shares', [
            'committees' => ['chear'],
            'note' => 'Document only',
        ])->assertRedirect();

        $this->actingAs($chear)->get('/member/documents/'.$doc->id.'/download')->assertOk();
        $this->actingAs($chear)->get('/member/documents?view=folders&folder='.$cfimRoot->id)->assertNotFound();
        $this->actingAs($chear)->get('/member/documents?view=folders')->assertOk()->assertDontSee('CFIM — Committee Files');
    }

    public function test_document_move_changes_only_the_pointer_and_preserves_owner_status_shares_and_bytes(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $root = $this->root('cfim');
        $destination = $this->createFolder($cfim, $root, 'Moved here');
        $doc = $this->uploadAs($cfim, $root, 'Move me');
        $this->approve($doc, $admin);

        $this->actingAs($admin)->post('/admin/documents/'.$doc->id.'/shares', [
            'committees' => ['chear'],
            'note' => 'Keep this share',
        ])->assertRedirect();

        $before = $doc->fresh();
        $this->actingAs($cfim)->post('/member/documents/'.$doc->id.'/move', [
            'folder_id' => $destination->id,
            'from_folder_id' => $root->id,
            'tab' => 'approved',
        ])->assertRedirect();

        $after = $doc->fresh();
        $this->assertSame($destination->id, $after->folder_id);
        $this->assertSame($before->uploaded_by, $after->uploaded_by);
        $this->assertSame($before->committee_key, $after->committee_key);
        $this->assertSame($before->status, $after->status);
        $this->assertSame($before->stored_path, $after->stored_path);
        $this->assertSame($before->hash, $after->hash);
        $this->assertSame(1, $after->shares()->count());
        $this->assertDatabaseHas('document_activities', [
            'document_id' => $doc->id,
            'action' => DocumentActivity::MOVED,
            'user_id' => $cfim->id,
        ]);
        $this->assertDatabaseHas('folder_activities', [
            'folder_id' => $destination->id,
            'action' => FolderActivity::MOVED,
        ]);

        $this->actingAs($chear)->get('/member/documents/'.$doc->id.'/download')->assertOk();
        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$destination->id.'&tab=approved')
            ->assertOk()
            ->assertSee('Move me')
            ->assertSee('Ownership, status and sharing unchanged.');
        $this->actingAs($cfim)->get('/member/documents?view=folders&folder='.$root->id.'&tab=approved')
            ->assertOk()
            ->assertDontSee('Move me');

        // The loser of a concurrent move still carries the old source tab.
        $this->actingAs($cfim)->post('/member/documents/'.$doc->id.'/move', [
            'folder_id' => $destination->id,
            'from_folder_id' => $root->id,
            'tab' => 'approved',
        ])->assertStatus(409);
        $this->assertSame($destination->id, $doc->fresh()->folder_id);
    }

    public function test_document_move_rejects_cross_committee_destinations_stale_tabs_and_cross_scope(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $root = $this->root('cfim');
        $child = $this->createFolder($cfim, $root, 'Child');
        $doc = $this->uploadAs($cfim, $root, 'Guarded move');
        $chearChild = $this->createFolder($chear, $this->root('chear'), 'Foreign');

        $this->actingAs($cfim)->post('/member/documents/'.$doc->id.'/move', [
            'folder_id' => $chearChild->id,
            'from_folder_id' => $root->id,
        ])->assertNotFound();

        $this->actingAs($chear)->post('/member/documents/'.$doc->id.'/move', [
            'folder_id' => $chearChild->id,
            'from_folder_id' => $root->id,
        ])->assertNotFound();

        $this->actingAs($cfim)->post('/member/documents/'.$doc->id.'/move', [
            'folder_id' => $child->id,
            'from_folder_id' => $chearChild->id,
        ])->assertStatus(409);

        $shared = $this->shared();
        $this->signInBound($admin)->post('/admin/folders/'.$shared->id.'/grants', [
            'actor_password' => 'admin-pass-1',
            'subject_type' => 'committee',
            'subject' => 'cfim',
            'can_manage' => 1,
        ])->assertRedirect();

        $this->actingAs($cfim)->post('/member/documents/'.$doc->id.'/move', [
            'folder_id' => $shared->id,
            'from_folder_id' => $root->id,
        ])->assertSessionHasErrors('folder_id');

        $this->assertSame($root->id, $doc->fresh()->folder_id);
    }

    public function test_upload_destination_tampering_is_denied_and_admin_can_target_shared(): void
    {
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        $chearChild = $this->createFolder($chear, $this->root('chear'), 'Foreign upload');

        Storage::fake('documents');
        $this->actingAs($cfim)->post('/member/documents', [
            'title' => 'Tampered destination',
            'folder_id' => $chearChild->id,
            'file' => $this->pdf(),
        ])->assertNotFound();

        $this->assertDatabaseMissing('documents', ['title' => 'Tampered destination']);

        Storage::fake('documents');
        $this->actingAs($cfim)->post('/member/documents', [
            'title' => 'Unknown destination',
            'folder_id' => 999999,
            'file' => $this->pdf(),
        ])->assertNotFound();
        $this->assertDatabaseMissing('documents', ['title' => 'Unknown destination']);

        $admin = $this->admin();
        $shared = $this->shared();
        Storage::fake('documents');
        $this->actingAs($admin)->post('/admin/documents', [
            'committee_key' => 'cfim',
            'folder_id' => $shared->id,
            'title' => 'Admin shared upload',
            'file' => $this->pdf(),
        ])->assertRedirect();

        $doc = Document::query()->where('title', 'Admin shared upload')->firstOrFail();
        $this->assertSame($shared->id, $doc->folder_id);
        $this->assertSame('cfim', $doc->committee_key);
    }

    public function test_stale_folder_tab_is_rejected(): void
    {
        $member = $this->member('cfim');
        $folder = $this->createFolder($member, $this->root('cfim'), 'Stale tab');
        $stale = $folder->updated_at?->toIso8601String();

        $this->travel(2)->seconds();
        $folder->update(['name' => 'Changed elsewhere']);

        $this->actingAs($member)->put('/member/folders/'.$folder->id, [
            'name' => 'Stale write',
            'updated_at' => $stale,
            'tab' => 'draft',
        ])->assertStatus(409);

        $this->assertSame('Changed elsewhere', $folder->fresh()->name);
    }

    public function test_root_folder_structural_mutations_are_refused_by_the_service(): void
    {
        $member = $this->member('cfim');
        $root = $this->root('cfim');

        try {
            FolderService::rename($member, $root, 'Renamed root');
            $this->fail('Root rename should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('folder', $exception->errors());
        }

        try {
            FolderService::archive($member, $root);
            $this->fail('Root archive should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('folder', $exception->errors());
        }

        try {
            FolderService::deleteEmpty($member, $root);
            $this->fail('Root deletion should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('folder', $exception->errors());
        }
    }

    public function test_active_committee_switch_cannot_show_stale_folder_data(): void
    {
        $user = $this->member('cfim', 'multi.folder@example.test');
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
            'expires_at' => null,
        ]);
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => 'chear',
            'position' => 'Member',
            'active' => true,
            'expires_at' => null,
        ]);

        $cfimFolder = $this->createFolder($user, $this->root('cfim'), 'CFIM only', 'cfim');
        $chearFolder = $this->createFolder($user, $this->root('chear'), 'CHEAR only', 'chear');

        $this->actingAs($user)
            ->withSession([CommitteeContext::SESSION_KEY => 'cfim'])
            ->get('/member/documents?folder='.$cfimFolder->id)
            ->assertOk()
            ->assertSee('CFIM only');

        $this->actingAs($user)
            ->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get('/member/documents?folder='.$cfimFolder->id)
            ->assertNotFound();

        $this->actingAs($user)
            ->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get('/member/documents?folder='.$chearFolder->id)
            ->assertOk()
            ->assertSee('CHEAR only');
    }

    public function test_shared_folder_counts_do_not_leak_foreign_documents(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $shared = $this->shared();
        $child = FolderService::create($admin, $shared, 'Shared child');

        Storage::fake('documents');
        $this->actingAs($admin)->post('/admin/documents', [
            'committee_key' => 'chear',
            'folder_id' => $shared->id,
            'title' => 'CHEAR only in shared',
            'file' => $this->pdf('chear-only.pdf'),
        ])->assertRedirect();

        $doc = Document::query()->where('title', 'CHEAR only in shared')->firstOrFail();
        $this->actingAs($admin)->post('/admin/documents/'.$doc->id.'/move', [
            'folder_id' => $child->id,
            'from_folder_id' => $shared->id,
        ])->assertRedirect();

        FolderService::grant($admin, $shared, 'committee', 'cfim', false);

        $this->assertSame([], FolderService::documentCounts($cfim, [$child->id]));
        $this->actingAs($cfim)->get('/member/documents?folder='.$shared->id)
            ->assertOk()
            ->assertSee('Shared child')
            ->assertDontSee('CHEAR only in shared');
        $this->actingAs($cfim)->get('/member/documents?folder='.$child->id)
            ->assertOk()
            ->assertDontSee('CHEAR only in shared');
        // The move is recorded in the folder's activity (folder information dialog), without leaking
        // the other committee's document.
        $activity = $this->actingAs($cfim)->getJson(route('member.folders.info', $child))->assertOk()->json('activity');
        $this->assertContains('Moved', array_column($activity, 'action'));
        $this->assertStringNotContainsString('CHEAR only in shared', json_encode($activity));
    }

    public function test_document_move_rolls_back_when_the_audit_write_fails(): void
    {
        $cfim = $this->member('cfim');
        $root = $this->root('cfim');
        $destination = $this->createFolder($cfim, $root, 'Rollback destination');
        $doc = $this->uploadAs($cfim, $root, 'Rollback move');
        $doc->update(['status' => 'approved']);

        FolderActivity::creating(function (FolderActivity $activity): void {
            throw new RuntimeException('forced folder audit failure');
        });

        try {
            FolderService::moveDocument($cfim, $doc, $destination);
            $this->fail('The forced audit failure should abort the move.');
        } catch (RuntimeException $exception) {
            $this->assertSame('forced folder audit failure', $exception->getMessage());
        } finally {
            FolderActivity::flushEventListeners();
        }

        $this->assertSame($root->id, $doc->fresh()->folder_id);
        $this->assertDatabaseMissing('document_activities', [
            'document_id' => $doc->id,
            'action' => DocumentActivity::MOVED,
        ]);
        $this->assertDatabaseMissing('folder_activities', [
            'folder_id' => $destination->id,
            'action' => FolderActivity::MOVED,
        ]);
    }

    public function test_upload_abuse_and_invalid_folder_input_are_rejected(): void
    {
        $cfim = $this->member('cfim');
        $root = $this->root('cfim');

        Storage::fake('documents');
        $this->actingAs($cfim)->post('/member/documents', [
            'title' => 'Executable upload',
            'folder_id' => $root->id,
            'file' => UploadedFile::fake()->createWithContent('payload.php', '<?php echo "x";'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('documents', ['title' => 'Executable upload']);

        $this->actingAs($cfim)->post('/member/folders', [
            'parent_id' => $root->id,
            'name' => 'bad/name',
            'tab' => 'draft',
        ])->assertSessionHasErrors('name');

        $this->actingAs($cfim)->post('/member/folders', [
            'parent_id' => $root->id,
            'name' => str_repeat('a', 121),
            'tab' => 'draft',
        ])->assertSessionHasErrors('name');

        $this->actingAs($cfim)->post('/member/folders', [
            'parent_id' => $root->id,
            'name' => '',
            'tab' => 'draft',
        ])->assertSessionHasErrors('name');

        $this->actingAs($cfim)->post('/member/folders', [
            'parent_id' => 999999,
            'name' => 'Unknown parent',
            'tab' => 'draft',
        ])->assertNotFound();
    }

    public function test_shared_tab_does_not_render_a_stale_folder_context(): void
    {
        $cfim = $this->member('cfim');
        $admin = $this->admin();
        $shared = $this->shared();
        FolderService::grant($admin, $shared, 'committee', 'cfim', false);

        $this->actingAs($cfim)->get('/member/documents?tab=shared&folder='.$shared->id)
            ->assertOk()
            ->assertDontSee('Recent folder activity');
    }
}
