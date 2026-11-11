<?php

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderPlacement;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\FolderAccess;
use App\Services\FolderService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class PersonalFolderTest extends TestCase
{
    use ProtectedActionFixtures;

    public function test_personal_folder_ownership_and_placement_schema_is_available(): void
    {
        $this->assertTrue(Schema::hasColumns('folders', ['owner_id']));
        $this->assertTrue(Schema::hasColumns('folders', ['root_owner_key']));
        $this->assertTrue(Schema::hasTable('folder_placements'));
        $this->assertTrue(Schema::hasColumns('folder_placements', ['user_id', 'folder_id', 'document_id']));
    }

    public function test_materialized_root_owner_key_is_set_from_personal_owner(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $first = FolderService::create($owner, $root, 'Integrity folder');
        $this->assertSame($owner->id, $root->root_owner_key);
        $this->assertSame($owner->id, $first->root_owner_key);
        $this->assertSame($root->id, $first->parent_id);
    }

    public function test_database_rejects_duplicate_personal_children_even_when_nullable_key_columns_are_null(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        FolderService::create($owner, $root, 'Unique sibling');

        $this->assertDatabaseConstraintRejectsDuplicateFolder([
            'scope' => Folder::SCOPE_PERSONAL,
            'committee_key' => null,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Unique sibling',
            'name_normalized' => 'unique sibling',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
    }

    public function test_database_rejects_duplicate_personal_roots_despite_null_committee_and_parent(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        FolderService::personalRootFor($owner);

        $this->assertDatabaseConstraintRejectsDuplicateFolder([
            'scope' => Folder::SCOPE_PERSONAL,
            'committee_key' => null,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => null,
            'name' => 'My folders',
            'name_normalized' => 'my folders',
            'depth' => 0,
            'created_by' => $owner->id,
        ]);
    }

    public function test_same_name_is_allowed_across_personal_trees_and_under_different_parents(): void
    {
        $firstOwner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $secondOwner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $firstRoot = FolderService::personalRootFor($firstOwner);
        $secondRoot = FolderService::personalRootFor($secondOwner);

        $firstChild = FolderService::create($firstOwner, $firstRoot, 'Shared label');
        $otherTreeChild = FolderService::create($secondOwner, $secondRoot, 'Shared label');
        $nestedParent = FolderService::create($firstOwner, $firstRoot, 'Nested parent');
        $otherParentChild = FolderService::create($firstOwner, $nestedParent, 'Shared label');

        $this->assertNotSame($firstChild->id, $otherTreeChild->id);
        $this->assertNotSame($firstChild->id, $otherParentChild->id);
    }

    public function test_folder_unique_index_preserves_committee_and_shared_root_boundaries(): void
    {
        $cfimRoot = Folder::query()->whereNull('parent_id')->where('scope', Folder::SCOPE_COMMITTEE)->where('committee_key', 'cfim')->firstOrFail();
        $sharedRoot = Folder::query()->whereNull('parent_id')->where('scope', Folder::SCOPE_SHARED)->firstOrFail();
        $actor = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);
        $committeeChild = FolderService::create($actor, $cfimRoot, 'Scoped label');
        $sharedChild = FolderService::create($actor, $sharedRoot, 'Scoped label');

        $this->assertNotSame($committeeChild->id, $sharedChild->id);
        $this->assertDatabaseConstraintRejectsDuplicateFolder([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => 'cfim',
            'owner_id' => null,
            'root_owner_key' => 0,
            'parent_id' => null,
            'name' => $cfimRoot->name,
            'name_normalized' => $cfimRoot->name_normalized,
            'depth' => 0,
        ]);
        $this->assertDatabaseConstraintRejectsDuplicateFolder([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => 'cfim',
            'owner_id' => null,
            'root_owner_key' => 0,
            'parent_id' => $cfimRoot->id,
            'name' => 'Scoped label',
            'name_normalized' => 'scoped label',
            'depth' => 1,
        ]);
        $this->assertDatabaseConstraintRejectsDuplicateFolder([
            'scope' => Folder::SCOPE_SHARED,
            'committee_key' => null,
            'owner_id' => null,
            'root_owner_key' => 0,
            'parent_id' => $sharedRoot->id,
            'name' => 'Scoped label',
            'name_normalized' => 'scoped label',
            'depth' => 1,
        ]);
        $sharedDuplicate = [
            'scope' => Folder::SCOPE_SHARED,
            'committee_key' => null,
            'owner_id' => null,
            'root_owner_key' => 0,
            'parent_id' => $sharedRoot->id,
            'name' => 'Scoped label',
            'name_normalized' => 'scoped label',
            'depth' => 1,
        ];
        $this->assertDatabaseConstraintRejectsDuplicateFolder($sharedDuplicate);
    }

    public function test_archived_siblings_allow_name_reuse_and_active_uniqueness_blocks_restore_conflicts(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        UserCommitteeAssignment::create([
            'user_id' => $owner->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);
        $root = FolderService::personalRootFor($owner);
        $folder = FolderService::create($owner, $root, 'Archived name');
        FolderService::archive($owner, $folder);

        $folder = $folder->fresh();
        $this->assertNotNull($folder->archived_at);

        // An archived sibling must not hold its active name hostage.
        $replacement = FolderService::create($owner, $root, 'Archived name');
        $this->assertNull($replacement->archived_at);

        // FolderService::restore() is policy-gated and FolderAccess::canManage()
        // denies archived personal folders (a pre-existing product gap recorded
        // in the acceptance report). The database-level contract is verified
        // directly here instead: uniqueness only covers active rows.
        $otherOwner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $this->actingAs($otherOwner)->post('/member/folders/'.$folder->id.'/restore')
            ->assertNotFound();

        // The active sibling now holds the name, so un-archiving (the
        // restore-equivalent database effect) must be rejected: the unique key
        // covers active rows only, and two live same-name siblings remain
        // impossible. FolderService::restore() mirrors this with a friendly
        // validation error; service-level coverage for an actual restore is
        // the committee test below.
        try {
            $folder->update(['archived_at' => null, 'archived_by' => null]);
            $this->fail('Database accepted two active siblings with the same name.');
        } catch (QueryException) {
            $this->assertNotNull($folder->fresh()->archived_at, 'The archived sibling must stay archived after a rejected restore.');
        }
    }

    public function test_restore_of_archived_committee_folder_is_rejected_while_an_active_same_name_sibling_exists(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);
        $root = Folder::query()->whereNull('parent_id')->where('scope', Folder::SCOPE_COMMITTEE)->where('committee_key', 'cfim')->firstOrFail();

        $folder = FolderService::create($member, $root, 'Conflicting label');
        FolderService::archive($member, $folder);
        FolderService::create($member, $root, 'Conflicting label');

        try {
            FolderService::restore($member, $folder);
            $this->fail('Restore must be blocked while an active sibling holds the same name.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('folder', $exception->errors());
        }

        $this->assertNotNull($folder->fresh()->archived_at);
    }

    private function assertDatabaseConstraintRejectsDuplicateFolder(array $attributes): void
    {
        $this->expectException(QueryException::class);
        Folder::query()->create($attributes);
    }

    public function test_database_rejects_a_folder_with_a_missing_parent(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);

        $this->expectException(QueryException::class);
        Folder::query()->create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => 99999999,
            'name' => 'Missing parent',
            'name_normalized' => 'missing parent',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
    }

    public function test_personal_root_is_idempotent_and_visible_only_to_its_owner_including_admins(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $other = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $root = FolderService::personalRootFor($owner);

        $this->assertSame($root->id, FolderService::personalRootFor($owner)->id);
        $this->assertSame('My folders', $root->name);
        $this->assertSame($owner->id, $root->owner_id);
        $this->assertSame($owner->id, $root->root_owner_key);
        $this->assertContains($root->id, collect(FolderAccess::rootsFor($owner))->pluck('id')->all());
        $this->assertNotContains($root->id, collect(FolderAccess::rootsFor($other))->pluck('id')->all());
        $this->assertNotContains($root->id, collect(FolderAccess::rootsFor($admin))->pluck('id')->all());
        $this->assertFalse(FolderAccess::canView($admin, $root));
        $this->assertTrue(FolderAccess::canView($owner, $root));
        $this->assertSame(Folder::SCOPE_PERSONAL, $root->scope);

        $child = FolderService::create($owner, $root, 'Owned child');
        $this->assertSame($owner->id, $child->root_owner_key);
    }

    public function test_personal_placement_counts_start_with_current_document_visibility(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Filed',
            'name_normalized' => 'filed',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
        $document = Document::query()->create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'title' => 'Visible test document',
            'original_name' => 'visible.pdf',
            'stored_path' => 'test/visible.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('a', 64),
            'status' => 'approved',
        ]);
        FolderPlacement::create(['user_id' => $owner->id, 'folder_id' => $folder->id, 'document_id' => $document->id]);

        $this->assertSame([$folder->id => 1], FolderService::personalPlacementCounts($owner, [$folder->id]));

        $owner->update(['committee_key' => 'chear']);
        $this->assertSame([], FolderService::personalPlacementCounts($owner, [$folder->id]));
        $this->assertDatabaseHas('folder_placements', ['user_id' => $owner->id, 'document_id' => $document->id]);
    }

    public function test_member_can_place_visible_document_without_mutating_canonical_document(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Reference',
            'name_normalized' => 'reference',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
        $document = Document::query()->create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'folder_id' => $root->id,
            'title' => 'Visible test document',
            'original_name' => 'visible.pdf',
            'stored_path' => 'test/visible.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('a', 64),
            'status' => 'approved',
        ]);

        $placement = FolderService::placeDocument($owner, $document, $folder);

        $this->assertSame($folder->id, $placement->folder_id);
        $createdActivity = FolderActivity::query()
            ->where('folder_id', $folder->id)
            ->where('action', FolderActivity::CREATED)
            ->where('meta->kind', 'document_placement')
            ->firstOrFail();
        $this->assertSame($owner->id, $createdActivity->user_id);
        $this->assertSame($document->id, $createdActivity->meta['document_id']);
        $this->assertSame(1, FolderService::personalDocuments($owner, $folder)->count());
        $this->assertSame(1, FolderService::personalPlacementCounts($owner, [$folder->id])[$folder->id]);
        $this->assertSame($root->id, $document->fresh()->folder_id);
        $this->assertSame('approved', $document->fresh()->status);
        $this->assertSame($document->hash, $document->fresh()->hash);

        $destination = FolderService::create($owner, $root, 'Moved reference');
        FolderService::moveDocumentPlacement($owner, $document, $destination);
        $movedActivity = FolderActivity::query()
            ->where('folder_id', $destination->id)
            ->where('action', FolderActivity::MOVED)
            ->where('meta->kind', 'document_placement')
            ->firstOrFail();
        $this->assertSame($owner->id, $movedActivity->user_id);
        $this->assertSame($folder->id, $movedActivity->meta['from_folder_id']);
        $this->assertSame($destination->id, $movedActivity->meta['to_folder_id']);

        FolderService::removePlacement($owner, $document);
        $this->assertDatabaseMissing('folder_placements', ['user_id' => $owner->id, 'document_id' => $document->id]);
        $this->assertSame($root->id, $document->fresh()->folder_id);
        $this->assertDatabaseHas('folder_activities', [
            'folder_id' => $destination->id,
            'user_id' => $owner->id,
            'action' => FolderActivity::DELETED,
        ]);
    }

    public function test_personal_placement_routes_are_owner_scoped_and_preserve_another_users_state(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $other = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        foreach ([$owner, $other] as $user) {
            UserCommitteeAssignment::create([
                'user_id' => $user->id,
                'committee_key' => 'cfim',
                'position' => 'Member',
                'active' => true,
            ]);
        }

        $root = FolderService::personalRootFor($owner);
        $folder = FolderService::create($owner, $root, 'Owned placement destination');
        $document = Document::query()->create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'title' => 'Shared committee document',
            'original_name' => 'shared.pdf',
            'stored_path' => 'test/shared.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('e', 64),
            'status' => 'approved',
        ]);

        $this->actingAs($owner)->post(route('member.documents.placements.store', $document), [
            'folder_id' => $folder->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('folder_placements', [
            'user_id' => $owner->id,
            'folder_id' => $folder->id,
            'document_id' => $document->id,
        ]);

        $snapshot = fn (): array => [
            'placements' => FolderPlacement::query()
                ->where('document_id', $document->id)
                ->orderBy('id')
                ->get()
                ->map(fn (FolderPlacement $placement): array => $placement->getAttributes())
                ->all(),
            'activities' => FolderActivity::query()
                ->whereIn('folder_id', [$root->id, $folder->id])
                ->orderBy('id')
                ->get()
                ->map(fn (FolderActivity $activity): array => $activity->getAttributes())
                ->all(),
            'document' => $document->fresh()->only(['folder_id', 'stored_path', 'hash', 'status']),
        ];
        $before = $snapshot();

        $this->actingAs($other)->post(route('member.documents.placements.store', $document), [
            'folder_id' => $folder->id,
        ])->assertNotFound();
        $this->assertSame($before, $snapshot());

        $this->actingAs($other)->put(route('member.documents.placements.update', $document), [
            'folder_id' => $folder->id,
        ])->assertNotFound();
        $this->assertSame($before, $snapshot());

        $this->actingAs($other)->delete(route('member.documents.placements.destroy', $document))
            ->assertRedirect();
        $this->assertSame($before, $snapshot());
    }

    public function test_personal_folder_routes_are_owner_scoped_for_members_and_admins(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $other = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Private',
            'name_normalized' => 'private',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($other)->put('/member/folders/'.$folder->id, ['name' => 'Taken'])->assertNotFound();
        $this->actingAs($admin)->post('/admin/folders/'.$root->id.'/archive')->assertNotFound();
        $this->actingAs($admin)->get('/admin/documents?folder='.$root->id)->assertNotFound();

        $this->actingAs($owner)->put('/member/folders/'.$folder->id, ['name' => 'Renamed'])->assertRedirect();
        $this->assertDatabaseHas('folders', ['id' => $folder->id, 'name' => 'Renamed']);
    }

    public function test_personal_folder_documents_page_uses_personal_placements_and_unfiled_view(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Reference',
            'name_normalized' => 'reference',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
        $document = Document::query()->create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'folder_id' => $root->id,
            'title' => 'Personal placement document',
            'original_name' => 'personal.pdf',
            'stored_path' => 'test/personal.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('b', 64),
            'status' => 'approved',
        ]);
        FolderService::placeDocument($owner, $document, $folder);

        $this->actingAs($owner)->get('/member/documents?folder='.$folder->id.'&tab=approved')
            ->assertOk()
            ->assertSee('Personal placement document')
            ->assertSee('data-folder-workspace', false)
            ->assertSee('data-folder-content', false);
        $this->actingAs($owner)->get('/member/documents?folder=personal&tab=approved')
            ->assertOk()
            ->assertSee('Personal placement document')
            ->assertSee('data-folder-workspace', false);
        $this->actingAs($owner)->get('/member/documents?folder=unfiled&tab=approved')
            ->assertOk()
            ->assertDontSee('Personal placement document')
            ->assertSee('Unfiled');
        $this->actingAs($owner)->get('/member/documents?folder='.$root->id.'&tab=approved')
            ->assertOk()
            ->assertSee('Personal placement document');
        $this->actingAs($owner)->get('/member/documents?folder=unfiled&tab=approved')
            ->assertOk()
            ->assertDontSee('Place in my folders');
    }

    public function test_folder_navigation_is_not_inside_the_ajax_document_results_region(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'committee_key' => null,
            'name' => 'Scroll-preserving folder',
            'name_normalized' => 'scroll-preserving folder',
        ]);

        $response = $this->actingAs($owner)->get('/member/documents?folder='.$folder->id.'&tab=approved');
        $response->assertOk();

        $html = $response->getContent();
        $workspaceStart = strpos($html, '<section class="folder-workspace');
        $this->assertNotFalse($workspaceStart);
        $resultsStart = strpos($html, 'data-document-results');
        $this->assertNotFalse($resultsStart);
        $this->assertLessThan($workspaceStart, $resultsStart);
        $this->assertStringContainsString('data-folder-workspace', $html);
        $this->assertStringContainsString('data-folder-content', $html);
        $this->assertStringContainsString('data-folder-workspace', file_get_contents(public_path('js/pages/document-filter.js')));
    }

    public function test_shared_document_placement_is_hidden_after_share_expiry_without_deleting_placement(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Shared reference',
            'name_normalized' => 'shared reference',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
        $document = Document::query()->create([
            'committee_key' => 'chear',
            'uploaded_by' => null,
            'folder_id' => $root->id,
            'title' => 'Shared document',
            'original_name' => 'shared.pdf',
            'stored_path' => 'test/shared.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('c', 64),
            'status' => 'approved',
        ]);
        $share = DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'cfim',
            'recipient_user_id' => null,
            'shared_by' => null,
            'source' => DocumentShare::SOURCE_ADMIN,
            'expires_at' => now()->addDay(),
        ]);
        FolderService::placeDocument($owner, $document, $folder);

        $this->assertSame(1, FolderService::personalDocuments($owner, $folder)->count());
        $share->update(['expires_at' => now()->subSecond()]);
        $this->assertSame(0, FolderService::personalDocuments($owner, $folder)->count());
        $this->assertSame([], FolderService::personalPlacementCounts($owner, [$folder->id]));
        $this->assertDatabaseHas('folder_placements', ['user_id' => $owner->id, 'document_id' => $document->id]);
    }

    public function test_deleting_personal_folder_removes_only_placements_and_never_documents(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $folder = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Temporary',
            'name_normalized' => 'temporary',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
        $document = Document::query()->create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'folder_id' => $root->id,
            'title' => 'Keep original',
            'original_name' => 'keep.pdf',
            'stored_path' => 'test/keep.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('d', 64),
            'status' => 'approved',
        ]);
        FolderService::placeDocument($owner, $document, $folder);

        FolderService::deleteEmpty($owner, $folder);

        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
        $this->assertDatabaseMissing('folder_placements', ['document_id' => $document->id]);
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'folder_id' => $root->id, 'title' => 'Keep original']);
    }

    public function test_personal_folder_tree_rules_and_account_deletion_cascade(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $this->assertSame($owner->id, $root->root_owner_key);
        $parent = $root;
        for ($level = 1; $level <= Folder::MAX_DEPTH; $level++) {
            $parent = Folder::create([
                'scope' => Folder::SCOPE_PERSONAL,
                'owner_id' => $owner->id,
                'root_owner_key' => $owner->id,
                'parent_id' => $parent->id,
                'name' => 'Level '.$level,
                'name_normalized' => 'level '.$level,
                'depth' => $level,
                'created_by' => $owner->id,
            ]);
        }

        try {
            FolderService::create($owner, $parent, 'Too deep');
            $this->fail('Expected the personal-folder depth limit to be enforced.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('folders', ['name' => 'Too deep']);
        }

        $document = Document::query()->create([
            'committee_key' => 'cfim',
            'uploaded_by' => $owner->id,
            'folder_id' => $root->id,
            'title' => 'Account cleanup target',
            'original_name' => 'cleanup.pdf',
            'stored_path' => 'test/cleanup.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => str_repeat('e', 64),
            'status' => 'approved',
        ]);
        FolderService::placeDocument($owner, $document, $parent);
        $ownerId = $owner->id;

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        // Account deletion is protected: session-bound administrator plus fresh proof
        // (the factory's default password).
        $this->signInBound($admin)
            ->delete('/admin/members/'.$ownerId, ['actor_password' => 'password'])
            ->assertRedirect();

        $this->assertDatabaseMissing('folders', ['owner_id' => $ownerId]);
        $this->assertDatabaseMissing('folder_placements', ['user_id' => $ownerId]);
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'title' => 'Account cleanup target']);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_member_deletion_removes_only_that_members_personal_tree(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $root = FolderService::personalRootFor($owner);
        $child = Folder::create([
            'scope' => Folder::SCOPE_PERSONAL,
            'owner_id' => $owner->id,
            'root_owner_key' => $owner->id,
            'parent_id' => $root->id,
            'name' => 'Nested',
            'name_normalized' => 'nested',
            'depth' => 1,
            'created_by' => $owner->id,
        ]);
        $this->signInBound($admin)->delete('/admin/members/'.$owner->id, ['actor_password' => 'password'])->assertRedirect();
        $this->assertDatabaseMissing('folders', ['owner_id' => $owner->id]);
    }
}
